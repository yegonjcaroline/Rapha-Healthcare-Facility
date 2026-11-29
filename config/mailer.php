<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';
$autoload=dirname(__DIR__).'/vendor/autoload.php';
if(is_file($autoload))require_once $autoload;

function sendAppEmail(string $to,string $name,string $subject,string $html):bool
{
    $class='PHPMailer'.chr(92).'PHPMailer'.chr(92).'PHPMailer';
    if(!class_exists($class)){error_log('PHPMailer is missing; run composer install.');return false;}
    if(!getenv('SMTP_HOST')||!getenv('SMTP_USERNAME')||!getenv('SMTP_PASSWORD')){error_log('SMTP is not configured in .env.');return false;}
    try{
        $mail=new $class(true);
        $mail->isSMTP();
        $mail->Host=getenv('SMTP_HOST');
        $mail->SMTPAuth=true;
        $mail->Username=getenv('SMTP_USERNAME');
        $mail->Password=getenv('SMTP_PASSWORD');
        $mail->SMTPSecure=(getenv('SMTP_SECURE')==='ssl')?'ssl':'tls';
        $mail->Port=(int)(getenv('SMTP_PORT')?:587);
        $mail->CharSet='UTF-8';
        $mail->setFrom(getenv('MAIL_FROM_ADDRESS')?:getenv('SMTP_USERNAME'),getenv('MAIL_FROM_NAME')?:'Rapha Healthcare');
        $mail->addAddress($to,$name);
        $mail->isHTML(true);
        $mail->Subject=$subject;
        $mail->Body=$html;
        $mail->AltBody=strip_tags($html);
        return $mail->send();
    }catch(Throwable $e){error_log('SMTP error: '.$e->getMessage());return false;}
}
