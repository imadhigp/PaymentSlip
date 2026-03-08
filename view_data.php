<?php
$conn = new mysqli("localhost","root","","payroll");
if($conn->connect_error){ die("Connection failed: ".$conn->connect_error); }

// Get headers
$columns = [];
$result = $conn->query("SELECT column_name FROM payroll_columns ORDER BY id ASC");
while($row = $result->fetch_assoc()){
    $columns[] = $row['column_name'];
}

// Get all JSON rows
$dataResult = $conn->query("SELECT * FROM payroll_data_json");
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Excel Data</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
</head>

<body style="padding:20px; font-family:Arial;">

    <h2>Excel Data</h2>

    <table id="excelTable" class="display" style="width:100%">
        <thead>
            <tr>
                <?php foreach($columns as $col): ?>
                    <th><?php echo htmlspecialchars($col); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $dataResult->fetch_assoc()): 
                $rowData = json_decode($row['row_data'], true);
            ?>
            <tr>
                <?php foreach($columns as $i => $col): ?>
                    <td><?php echo htmlspecialchars($rowData[$i] ?? ''); ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endwhile; ?>
        </tbody>
</table>

<script>
$(document).ready(function(){
    $('#excelTable').DataTable({
        paging:true,
        searching:true,
        ordering:true,
        pageLength:20
    });
});
</script>

</body>
</html>