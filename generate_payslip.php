

<?php
$conn = new mysqli("localhost", "root", "", "payroll");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// 1. Fetch all columns and categorize them
$columns = [];
$additions = [];
$deductions = [];
$none_cols = [];

$res = $conn->query("SELECT id, column_name, column_type FROM payroll_columns ORDER BY id ASC");
$index = 0;
while ($row = $res->fetch_assoc()) {
    $col_info = ['name' => $row['column_name'], 'index' => $index];
    $columns[] = $col_info;
    
    if ($row['column_type'] == 'addition') {
        $additions[] = $col_info;
    } elseif ($row['column_type'] == 'deduction') {
        $deductions[] = $col_info;
    } else {
        $none_cols[] = $col_info;
    }
    $index++;
}
$res = $conn->query("SELECT id, column_name, column_type FROM payroll_columns ORDER BY id ASC");
$none_cols = [];
$additions = [];
$deductions = [];
$index = 0;

while ($row = $res->fetch_assoc()) {
    $col_info = ['name' => $row['column_name'], 'index' => $index];
    if ($row['column_type'] == 'addition') { $additions[] = $col_info; }
    elseif ($row['column_type'] == 'deduction') { $deductions[] = $col_info; }
    else { $none_cols[] = $col_info; }
    $index++;
}

$dataResult = $conn->query("SELECT row_data FROM payroll_data_json");

// Define which columns are "Main Info" so they don't repeat in the loop later
$main_info_names = ['Employee No', 'Employee Name', 'Designation', 'EPF No' , 'NIC', 'Acc:', 'Month', 'Bank', 'Branch', 'Status'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generated Payslips</title>
    <style>
        /* CSS from your pay-slip1.html template */
        @media print { .page-break { page-break-after: always; } }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .payslip { width: 10.2cm; min-height: 24cm; background: #ffffff; border: 1px solid #ccc; box-sizing: border-box; }
        .header { text-align: center; margin-bottom: 10px; scale: 0.8; }
        .section { margin-top: 10px;   padding-bottom: 5px; padding-left: 10px; padding-right: 10px; }
        .section h4 { margin: 5px 0; text-transform: uppercase; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; font-size: 12px; padding: 3px 0; }
        .right { text-align: right; }
        .footer { font-size: 10px; margin-top: 20px; text-align: center; }
        .wrapper{
            display: flex;
            flex-wrap: wrap;
        }
        .p{
          margin: 5px 0; text-transform: uppercase; font-size: 11px; 
        }
    </style>
</head>
<body>

<div class="wrapper">

 


    <?php

    // Helper function
    function getVal($name, $none_cols, $rowData) {
        foreach ($none_cols as $c) {
            if (trim($c['name']) == $name) {
                return $rowData[$c['index']] ?? '';
            }
        }
        return '';
    }
    ?>
    
    <?php 
    $count = 0;
    while ($row = $dataResult->fetch_assoc()): 
        $rowData = json_decode($row['row_data'], true);
    ?>

    <div class="payslip">
        <div class="header">
        <img src="glitz-logo.jpg" alt="Company Logo"
style="width:70px; height:auto; position:absolute; top:4px; left:10px;">
            <h2><?php echo getVal('EPF Company', $none_cols, $rowData); ?></h2>
            <p style="font-size:11px;">280/1 A, Batagolla Road, Yakkala
                <p style="font-size:11px;">Gampaha, Sri Lanka</p>
            <hr style=" border-bottom: 1px solid #000;">
            <p>Pay Slip - January 2026</p>
        </div>
        
        <div class="section">
            <table style="width:100%;
                border-collapse: collapse;  
                margin-top: 5px;">
                <tr>
                    <td style="font-size:15px; weight: bold;"><strong>  <?php echo getVal('Employee Name', $none_cols, $rowData); ?> <strong></td>
                </tr>
                <tr>
                    <td><strong>Employee No:<?php echo getVal('Employee No', $none_cols, $rowData); ?></strong></td>
                </tr>
                <tr>
                    <td  width="50%"> NIC: 
                    <?php echo getVal('NIC', $none_cols, $rowData); ?></td>
                    <td width="50%">  EPF No: 
                    <?php echo getVal('EPF No', $none_cols, $rowData); ?></td>
                </tr>

                <tr>
                    <td>Designation: 
                    <?php echo getVal('Designation', $none_cols, $rowData); ?></td>
                    <td > Acc: 
                    <?php echo getVal('Acc:', $none_cols, $rowData); ?></td>
                </tr>

                <tr>
                    <td>  Month: 
                    <?php echo getVal('Month', $none_cols, $rowData); ?></td>
                    <td> Bank: 
                    <?php echo getVal('Bank', $none_cols, $rowData); ?></td>
                </tr>     
                

                <tr>
                        <td>  Status: 
                        <?php echo getVal('Status', $none_cols, $rowData); ?></td>
                        <td> Branch: 
                        <?php echo getVal('Branch', $none_cols, $rowData); ?></td>
                
                </tr>

                    
            </table>
        </div>

        <div class="section">
            <!-- <h4>Earnings / Additions</h4> -->
            <table>
                <?php 
                $totalAdd = 0;
                foreach ($additions as $c): 
                    $amt = (float)($rowData[$c['index']] ?? 0);
                    $totalAdd += $amt;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td class="right"><?php echo number_format($amt, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th>Total Earnings</th>
                    <th class="right"><?php echo number_format($totalAdd, 2); ?></th>
                </tr>
            </table>
        </div>

        <div class="section">
            <h5>Deductions</h5>
            <table>
                <?php 
                $totalDed = 0;
                foreach ($deductions as $c): 
                    $amt = (float)($rowData[$c['index']] ?? 0);
                    $totalDed += $amt;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td class="right"><?php echo number_format($amt, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th>Total Deductions</th>
                    <th class="right"><?php echo number_format($totalDed, 2); ?></th>
                </tr>
            </table>
        </div>

        <div class="section">
            <table>
                <tr>
                    <th style="font-size: 14px;">Net Salary</th>
                    <th class="right" style="font-size: 14px;">
                        <?php echo number_format($totalAdd - $totalDed, 2); ?>
                    </th>
                </tr>
            </table>
            
        </div>
        <div style="padding-left: 10px; padding-right: 10px; font-size: 11px;">
            <br>
             <p> EPF Employer: ................................</p>
            <p>  ETF (3%): ....................................</p>
            <br>
        </div>

        <div style=" padding-left: 10px; padding-right: 10px;"><table><tr>
            <td><center>.......................................</center></td>
            <td><center>.......................................</center></td>
                </tr>

            <tr>
            <td><center>Date</center></td>
            <td><center>Signature</center></td>
            </tr>
            </table>
        
                </div>

        <div class="footer">
            <p>Printed on <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
    </div>
    


    <?php
    $count++;

    if ($count % 2 == 0) {
        echo '<div class="page-break"></div>';
    }
    ?>

    <?php endwhile; ?>
 </div>

</body>
</html>