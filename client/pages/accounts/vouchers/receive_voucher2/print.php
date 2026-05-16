

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Voucher Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <style>
        th, td {
            padding: 10px 15px;
        }
    </style>
</head>
<body class="flex flex-col items-center gap-[20px] ">

    <header class="bg-[#000] py-[10px] text-white w-full">
        
        <h1 class="font-semibold text-center text-[30px]">RECIEVE VOUCHER</h1>
        
    </header>

    <div class="border-b-[2px] border-black pb-[20px] text-center w-[700px]">
        <p>Ahsan Adil General Store</p>
        <p>North Nazimabad Near Taimoria Police Station Karachi, Sindh 74600 Pakistan</p>
        <p>Phone: 03456021836</p>
        <p>Email:</p>
    </div>

    <div class="flex flex-col gap-[20px] w-[700px]">

        <div class="flex justify-between items-center">
            <p>Voucher No:</p>
            <p>16</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Date</p>
            <p>2025-03-18</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Customer Name</p>
            <p>InnovaTech</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Customer Address</p>
            <p>Saadi Town Block 1</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Customer Phone</p>
            <p>03468918711</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Bill No:</p>
            <p>10</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Mode of Paayment:</p>
            <p>Bank</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Amount:</p>
            <p>Rs: 5,000.00</p>
        </div>

        <div class="flex justify-between items-center">
            <p>Slip/Check No:</p>
            <p>Mez-6985214</p>
        </div>

        <p class="bg-[#E8F9FF] p-[10px]"><i>Amount in words: Five Thousand Only</i></p>

        <div class="flex justify-between items-center ">
            <p class="mt-[20px] border-t-[1px] border-black w-[200px] text-center">Prepared By:</p>

            <p class="mt-[20px] border-t-[1px] border-black w-[200px] text-center">Checked By:</p>

            <p class="mt-[20px] border-t-[1px] border-black w-[200px] text-center">Approved By:</p>
        </div>
    </div>

    

    <div class="flex justify-center gap-[30px] items-center w-[700px] mb-[20px]">
        <button type="button" class="bg-blue-600 py-[8px] px-[15px] rounded-[5px] text-white"><a href="index.html">Back to Receive Voucher</a></button>
        <button type="button" class="bg-red-600 py-[8px] px-[15px] rounded-[5px] text-white"><a href="">Print</a></button>
        <button type="button" class="bg-red-700 py-[8px] px-[15px] rounded-[5px] text-white relative"><a href="">Download PDF</a></button> 
        <button type="button" class="bg-yellow-600 py-[8px] px-[15px] rounded-[5px] text-white relative"><a href="">Export XML</a></button> 
    </div>


</body>
</html>