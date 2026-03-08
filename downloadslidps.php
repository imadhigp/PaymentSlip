<?php
require 'vendor/autoload.php';
use Dompdf\Dompdf;

ob_start();
include 'generate_payslip.php';
$html = ob_get_clean();

$dompdf = new Dompdf();
$dompdf->setPaper('A4', 'portrait');

$html = '
<style>

@page{
margin:0;
}

body{
margin:0;
padding:0;
font-family:Arial,sans-serif;
display:flex;
}

.wrapper{
width:100%;
display:flex;
}

.payslip{
width:50%;
float:left;
margin:0;
border:1px solid #000;
box-sizing:border-box;
padding:5px;
font-size:9px;
}

table{
width:100%;
font-size:9px;
border-collapse:collapse;
}

td,th{
padding:2px;
}

.page-break{
clear:both;
page-break-after:always;
}

</style>

<div class="wrapper">
'.$html.'
</div>
';

$dompdf->loadHtml($html);
$dompdf->set_option('isHtml5ParserEnabled', true);
$dompdf->set_option('isPhpEnabled', true);

$dompdf->render();
$dompdf->stream("all_payslips.pdf",["Attachment"=>true]);
?>