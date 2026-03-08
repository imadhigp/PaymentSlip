<?php
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

$conn = new mysqli("localhost","root","","payroll");
if($conn->connect_error){ die("Connection failed: ".$conn->connect_error); }

if(isset($_FILES['excel_file'])){

    $file = $_FILES['excel_file']['tmp_name'];
    $spreadsheet = IOFactory::load($file);
    $sheet = $spreadsheet->getActiveSheet();
    $mergedCells = $sheet->getMergeCells();

    $excelRows = [];
    $headers = [];

    foreach ($sheet->getRowIterator(1,$sheet->getHighestRow()) as $rowNumber => $row) {
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        $rowData = [];
        foreach ($cellIterator as $cell) {
            $cellValue = $cell->getValue();
            $skip = false;

            // Skip merged main headers in row 1
            if($rowNumber == 1){
                foreach ($mergedCells as $range){
                    if($cell->isInRange($range)){
                        $skip = true;
                        break;
                    }
                }
            }

            if(!$skip && $cellValue !== null && trim($cellValue) !== ''){
                $rowData[] = trim($cellValue);
            }
        }

        if(!empty($rowData)){
            // Save headers from first two rows only
            if($rowNumber <= 2){
                $headers = array_merge($headers, $rowData);
            } else {
                // Save remaining rows as data
                $excelRows[] = $rowData;
            }
        }
    }

    $headers = array_unique($headers);

    // Save headers to payroll_columns
    $conn->query("TRUNCATE TABLE payroll_columns");
    foreach($headers as $col){
        // if($col != '' && $col != 'S/N' && $col != 'Total'){
        if($col != ''){
            $stmt = $conn->prepare("INSERT INTO payroll_columns (column_name,column_type) VALUES (?, 'none')");
            $stmt->bind_param("s",$col);
            $stmt->execute();
        }
    }

    $conn->query("TRUNCATE TABLE payroll_data_json");

    $epfIndex = array_search('EPF Company', $headers); 
    $epfMap = [
        'GPP' => 'Glitz Park (Pvt) Ltd',
        'GTP' => 'Glitz Top (Pvt) Ltd',
        'GPS' => 'Glitz Park Service'
    ];

    // foreach($excelRows as $row){
    //     $json = json_encode($row);
    //     $stmt = $conn->prepare("INSERT INTO payroll_data_json (row_data) VALUES (?)");
    //     $stmt->bind_param("s",$json);
    //     $stmt->execute();
    // }

    foreach($excelRows as &$row){ 
        if($epfIndex !== false && isset($row[$epfIndex])){
            $shorthand = strtoupper(trim($row[$epfIndex]));
            if(isset($epfMap[$shorthand])){
                $row[$epfIndex] = $epfMap[$shorthand];
            }
        }
        $json = json_encode($row);
        $stmt = $conn->prepare("INSERT INTO payroll_data_json (row_data) VALUES (?)");
        $stmt->bind_param("s",$json);
        $stmt->execute();
    }
    echo "<p style='color:green;'>Excel uploaded successfully!</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Payroll Column Mapping</title>

<style>

    body{
        font-family: Arial;
        background:#f5f6fa;
        padding:30px;
    }

    h2{
        margin-bottom:10px;
    }

    .upload-box{
        margin-bottom:30px;
    }

    .row{
        display:flex;
        gap:20px;
    }

    .box{
        flex:1;
        background:white;
        padding:15px;
        border-radius:6px;
        box-shadow:0 2px 6px rgba(0,0,0,0.1);
        height:400px;
        overflow:auto;
    }

    .box h3{
        margin-top:0;
    }

    .column-item{
        display:flex;
        justify-content:space-between;
        align-items:center;
        background:#f1f2f6;
        padding:6px;
        margin-bottom:6px;
        border-radius:4px;
    }

    .column-item span{
        flex:1;
    }

    button{
        padding:4px 8px;
        margin-left:4px;
        border:none;
        border-radius:4px;
        cursor:pointer;
    }

    .addBtn{
        background:#2ed573;
        color:white;
    }

    .dedBtn{
        background:#ff4757;
        color:white;
    }

    .backBtn{
        background:#57606f;
        color:white;
    }

    .saveBtn{
        margin-top:20px;
        padding:10px 20px;
        background:#1e90ff;
        color:white;
        border:none;
        border-radius:6px;
        cursor:pointer;
        width: 14%;
    }

</style>
</head>

<body>

    <h2>Upload Payroll Excel</h2>

    <div class="upload-box">
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="excel_file" required>
            <button type="submit">Upload</button>
        </form>
    </div>

    <div class="row">
        <div class="box" id="columnsBox">
            <h3>Columns</h3>

            <?php
                $result = $conn->query("SELECT * FROM payroll_columns WHERE column_type='none'");
                while($row=$result->fetch_assoc()){
            ?>

            <div class="column-item" data-id="<?php echo $row['id']; ?>">
                <span><?php echo htmlspecialchars($row['column_name']); ?></span>
                <button class="addBtn" onclick="moveToAddition(this)">+</button>
                <button class="dedBtn" onclick="moveToDeduction(this)">-</button>
            </div>

            <?php } ?>
        </div>

        <div class="box">
            <h3>Additions</h3>
            <div id="additionBox"></div>
        </div>

        <div class="box">
            <h3>Deductions</h3>
            <div id="deductionBox"></div>
        </div>
    </div>

    <button class="saveBtn" onclick="saveMapping()">Save Mapping</button>

    <div style="margin-top:20px;">
        <a href="view_data.php" target="_blank">
            <button class="saveBtn" type="button" >View Excel Data</button>
        </a>
    </div>

    <div style="margin-top:20px;">
        <a  target="_blank">
            <button class="saveBtn" type="button" style=" width: 14%;" onclick="window.location.href='generate_payslip.php'">
                Generate Payslips
            </button>
        </a>
    </div>
    

    <script>
    function moveToAddition(btn){
        let item = btn.parentElement;

        item.innerHTML =
        `<span>${item.querySelector("span").innerText}</span>
        <button class="backBtn" onclick="moveBack(this)">Back</button>`;

        document.getElementById("additionBox").appendChild(item);
    }

    function moveToDeduction(btn){
        let item = btn.parentElement;

        item.innerHTML =
        `<span>${item.querySelector("span").innerText}</span>
        <button class="backBtn" onclick="moveBack(this)">Back</button>`;

        document.getElementById("deductionBox").appendChild(item);
    }

    function moveBack(btn){
        let item = btn.parentElement;
        let text = item.querySelector("span").innerText;

        item.innerHTML =
        `<span>${text}</span>
        <button class="addBtn" onclick="moveToAddition(this)">+</button>
        <button class="dedBtn" onclick="moveToDeduction(this)">-</button>`;

        document.getElementById("columnsBox").appendChild(item);
    }

    function saveMapping(){
        let additions=[];
        let deductions=[];

        document.querySelectorAll("#additionBox .column-item").forEach(el=>{
            additions.push(el.dataset.id);
        });

        document.querySelectorAll("#deductionBox .column-item").forEach(el=>{
            deductions.push(el.dataset.id);
        });

        fetch("save_mapping.php",{
            method:"POST",
            headers:{
                "Content-Type":"application/json"
            },
            body:JSON.stringify({
                addition:additions,
                deduction:deductions
            })
        })
        .then(res=>res.text())
        .then(data=>{
            alert("Mapping Saved Successfully");
        });
    }

    </script>
     <div style=" margin:20px 0;">
<a href="downloadslidps.php">
<button class="saveBtn" type="button" style=" width: 14%;  margin: left 20px;" onclick="window.location.href='downloadslidps.php'">
                Download All Payslips
            </button>
</a>
</div>

</body>
</html>