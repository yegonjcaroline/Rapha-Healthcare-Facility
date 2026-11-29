<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/config/mailer.php';
require_once dirname(__DIR__).'/includes/auth.php';
require_once dirname(__DIR__).'/includes/booking.php';

function gatewayCall(string $url,array $headers,?string $body=null):array
{
    $c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_HTTPHEADER=>$headers]);
    if($body!==null){curl_setopt($c,CURLOPT_POST,true);curl_setopt($c,CURLOPT_POSTFIELDS,$body);}
    $raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);
    if($raw===false){$error=curl_error($c);curl_close($c);throw new RuntimeException($error);}
    curl_close($c);$json=json_decode($raw,true);
    if(!is_array($json))throw new RuntimeException('Invalid payment gateway response.');
    return[$status,$json];
}

function markPaystackPaid(PDO $pdo,string $reference,string $gatewayRef,float $amount):bool
{
    $q=$pdo->prepare("SELECT p.id,p.appointment_id,p.amount,p.status,u.email,u.full_name
        FROM payments p JOIN patient_profiles x ON x.id=p.patient_id
        JOIN users u ON u.id=x.user_id
        WHERE p.reference=? AND p.method='paystack' LIMIT 1");
    $q->execute([$reference]);$payment=$q->fetch();
    if(!$payment||abs((float)$payment['amount']-$amount)>0.01)return false;

    if($payment['status']!=='successful'){
        $pdo->prepare("UPDATE payments SET status='successful',gateway_reference=?,verified_at=NOW() WHERE id=?")
            ->execute([$gatewayRef,$payment['id']]);
        sendAppEmail($payment['email'],$payment['full_name'],'KES 5 booking fee received',
            '<p>Your KES 5 booking fee was verified. Your appointment request is being sent to the doctor.</p>');
    }

    return releasePaidAppointment($pdo,(int)$payment['appointment_id']);
}

/* Verify Paystack transactions on the PHP server before releasing the request. */
if(($_GET['gateway']??'')==='paystack-return'){
    $reference=trim($_GET['reference']??'');$key=getenv('PAYSTACK_SECRET_KEY')?:'';
    $message='We could not verify this payment.';
    if($reference!==''&&$key!==''){
        try{
            [$code,$response]=gatewayCall(
                'https://api.paystack.co/transaction/verify/'.rawurlencode($reference),
                ['Authorization: Bearer '.$key,'Accept: application/json']
            );
            if($code===200&&($response['data']['status']??'')==='success'&&($response['data']['currency']??'')==='KES'){
                $amount=(int)($response['data']['amount']??0)/100;
                if(abs($amount-5.00)<0.01&&markPaystackPaid($pdo,$reference,(string)$response['data']['id'],$amount)){
                    $message='Payment verified. Your appointment request has been sent to the doctor.';
                }
            }
        }catch(Throwable $e){error_log('Paystack verify: '.$e->getMessage());}
    }
    $pageTitle='Booking payment status';include dirname(__DIR__).'/includes/header.php';?>
    <main class="mx-auto max-w-xl px-5 py-16"><section class="rounded-xl border bg-white p-8 text-center">
    <h1 class="text-2xl font-semibold"><?=escape($message)?></h1>
    <a class="mt-6 inline-block rounded bg-emerald-700 px-5 py-3 text-white" href="../dashboards/patient.php">Return to patient dashboard</a>
    </section></main><?php include dirname(__DIR__).'/includes/footer.php';exit;
}

requireRole('patient');
$appointmentId=(int)($_GET['appointment_id']??$_POST['appointment_id']??0);
$q=$pdo->prepare("SELECT a.id,a.status,a.patient_id,u.email,u.full_name
    FROM appointments a JOIN patient_profiles x ON x.id=a.patient_id
    JOIN users u ON u.id=x.user_id
    WHERE a.id=? AND x.user_id=? AND a.status='pending_payment' LIMIT 1");
$q->execute([$appointmentId,(int)$_SESSION['user_id']]);$appointment=$q->fetch();
if(!$appointment){http_response_code(404);exit('This appointment is not awaiting its KES 5 booking fee.');}

$error='';$notice='';$amount=5.00;
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals(csrfToken(),$_POST['csrf_token']??''))$error='Session expired. Refresh and try again.';
    else{
        $method=$_POST['method']??'';$reference='RPH'.date('ymdHis').bin2hex(random_bytes(4));
        if(!in_array($method,['mpesa','paystack'],true))$error='Choose M-Pesa or Paystack.';
        elseif($method==='paystack'){
            $secret=getenv('PAYSTACK_SECRET_KEY')?:'';
            if($secret==='')$error='Add your Paystack test secret to .env.';
            else try{
                $pdo->prepare("INSERT INTO payments(appointment_id,patient_id,amount,method,reference) VALUES(?,?,5.00,'paystack',?)")
                    ->execute([$appointmentId,$appointment['patient_id'],$reference]);
                $callback=rtrim(getenv('APP_URL')?:'http://127.0.0.1:8000','/').'/actions/payment.php?gateway=paystack-return';
                $body=json_encode(['email'=>$appointment['email'],'amount'=>500,'currency'=>'KES','reference'=>$reference,'callback_url'=>$callback]);
                [$code,$response]=gatewayCall('https://api.paystack.co/transaction/initialize',
                    ['Authorization: Bearer '.$secret,'Content-Type: application/json'],$body);
                if($code<300&&($response['status']??false)&&!empty($response['data']['authorization_url'])){
                    header('Location: '.$response['data']['authorization_url']);exit;
                }
                $pdo->prepare("UPDATE payments SET status='failed' WHERE reference=?")->execute([$reference]);
                $error='Paystack could not start checkout.';
            }catch(Throwable $e){
                error_log('Paystack initialization: '.$e->getMessage());
                $pdo->prepare("UPDATE payments SET status='failed' WHERE reference=?")->execute([$reference]);
                $error='Paystack checkout failed. Please try again.';
            }
        }else{
            $phone=preg_replace('/\\D/','',$_POST['phone']??'');
            if(preg_match('/^0[17][0-9]{8}$/',$phone))$phone='254'.substr($phone,1);
            $key=getenv('MPESA_CONSUMER_KEY')?:'';$secret=getenv('MPESA_CONSUMER_SECRET')?:'';
            $shortcode=getenv('MPESA_SHORTCODE')?:'';$passkey=getenv('MPESA_PASSKEY')?:'';
            $callback=getenv('MPESA_CALLBACK_URL')?:'';
            if(!preg_match('/^254[17][0-9]{8}$/',$phone))$error='Enter a valid Kenyan mobile number, for example 0712345678.';
            elseif(!$key||!$secret||!$shortcode||!$passkey||!str_starts_with($callback,'https://'))$error='Set Daraja sandbox credentials and an HTTPS callback URL in .env.';
            else try{
                $base=getenv('MPESA_ENV')==='production'?'https://api.safaricom.co.ke':'https://sandbox.safaricom.co.ke';
                [$code,$tokenResponse]=gatewayCall($base.'/oauth/v1/generate?grant_type=client_credentials',
                    ['Authorization: Basic '.base64_encode($key.':'.$secret)]);
                if($code!==200||empty($tokenResponse['access_token']))throw new RuntimeException('Daraja authentication failed.');
                $timestamp=(new DateTime('now',new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
                $password=base64_encode($shortcode.$passkey.$timestamp);
                $pdo->prepare("INSERT INTO payments(appointment_id,patient_id,amount,method,reference) VALUES(?,?,5.00,'mpesa',?)")
                    ->execute([$appointmentId,$appointment['patient_id'],$reference]);
                $request=[
                    'BusinessShortCode'=>$shortcode,'Password'=>$password,'Timestamp'=>$timestamp,
                    'TransactionType'=>getenv('MPESA_TRANSACTION_TYPE')?:'CustomerPayBillOnline',
                    'Amount'=>5,'PartyA'=>$phone,'PartyB'=>$shortcode,'PhoneNumber'=>$phone,
                    'CallBackURL'=>$callback,'AccountReference'=>substr($reference,0,12),
                    'TransactionDesc'=>'Rapha appointment booking fee'
                ];
                [$code,$response]=gatewayCall($base.'/mpesa/stkpush/v1/processrequest',
                    ['Authorization: Bearer '.$tokenResponse['access_token'],'Content-Type: application/json'],
                    json_encode($request));
                if($code>=300||empty($response['CheckoutRequestID']))throw new RuntimeException('STK Push request failed.');
                $pdo->prepare('UPDATE payments SET gateway_reference=? WHERE reference=?')
                    ->execute([$response['CheckoutRequestID'],$reference]);
                $notice='M-Pesa prompt sent. Approve the KES 5 payment on your phone.';
            }catch(Throwable $e){
                error_log('Daraja STK request: '.$e->getMessage());
                $pdo->prepare("UPDATE payments SET status='failed' WHERE reference=?")->execute([$reference]);
                $error='M-Pesa could not start. Check your sandbox settings and try again.';
            }
        }
    }
}
$pageTitle='Pay KES 5 booking fee';include dirname(__DIR__).'/includes/header.php';?>
<main class="mx-auto max-w-xl px-5 py-12"><section class="rounded-xl border bg-white p-7">
<h1 class="text-2xl font-semibold">Pay the KES 5 booking fee</h1>
<p class="mt-2 text-slate-600">Your request is sent to the doctor only after the payment is verified.</p>
<?php if($error):?><p role="alert" class="mt-4 bg-red-50 p-3 text-red-800"><?=escape($error)?></p><?php endif?>
<?php if($notice):?><p role="status" class="mt-4 bg-emerald-50 p-3 text-emerald-800"><?=escape($notice)?></p><?php endif?>
<form class="mt-6 space-y-4" method="post"><input type="hidden" name="csrf_token" value="<?=escape(csrfToken())?>"><input type="hidden" name="appointment_id" value="<?=$appointmentId?>">
<label class="block">Payment method<select name="method" id="method" class="mt-1 w-full border p-3" required><option value="">Choose method</option><option value="mpesa">M-Pesa</option><option value="paystack">Paystack</option></select></label>
<label id="phone-row" class="hidden block">M-Pesa phone<input class="mt-1 w-full border p-3" name="phone" placeholder="0712345678"></label>
<button class="rounded bg-emerald-700 px-5 py-3 font-semibold text-white">Pay KES 5</button></form>
<a class="mt-5 inline-block text-teal-800" href="../dashboards/patient.php">Back to dashboard</a></section></main>
<script>document.getElementById('method').addEventListener('change',e=>document.getElementById('phone-row').classList.toggle('hidden',e.target.value!=='mpesa'));</script>
<?php include dirname(__DIR__).'/includes/footer.php';?>