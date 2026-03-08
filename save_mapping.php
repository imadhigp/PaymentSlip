<?php
$conn = new mysqli("localhost","root","","payroll");

$data = json_decode(file_get_contents("php://input"),true);

foreach($data['addition'] as $id){

$conn->query("UPDATE payroll_columns SET column_type='addition' WHERE id=$id");

}

foreach($data['deduction'] as $id){

$conn->query("UPDATE payroll_columns SET column_type='deduction' WHERE id=$id");

}
?>