<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Ujian Susulan</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2cm 2.5cm 2cm 2.5cm;
        }
        body {
            margin: 0;
            padding: 0;
        }
        @include('pdf.partials.manual-template-styles')
    </style>
</head>
<body>
    @include('pdf.partials.form-ujian-susulan', ['forPdf' => true])
</body>
</html>
