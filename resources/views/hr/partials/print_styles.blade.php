{{-- تنسيق الطباعة الرسمية A4 (ترويسة، جدول، تواقيع، صورة منه). يستعمله الأمر الإداري وأمر التصويب. --}}
<style>
    @page {
        size: A4 portrait;
        margin: 1.2cm 1cm 1.4cm 1cm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Simplified Arabic', 'Traditional Arabic', 'Times New Roman', serif;
        direction: rtl;
        text-align: right;
        color: #000;
        font-size: 14px;
        line-height: 1.7;
        margin: 0 auto;
        max-width: 21cm;
        padding: 0.5cm;
        background: #fff;
    }

    /* ===== الترويسة ===== */
    .letterhead {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 10px;
        padding-bottom: 8px;
        border-bottom: 3px double #000;
    }

    .letterhead .org {
        justify-self: start;
        text-align: center;
        font-weight: bold;
        font-size: 14px;
        line-height: 1.6;
    }

    .letterhead .logo img {
        width: 85px;
        height: 85px;
        object-fit: contain;
    }

    .letterhead .ref {
        text-align: left;
        font-size: 14px;
        line-height: 2;
    }

    .letterhead .ref div {
        display: flex;
        justify-content: flex-end;
        gap: 6px;
    }

    .letterhead .ref .label {
        font-weight: bold;
    }

    .letterhead .ref .value {
        display: inline-block;
        min-width: 110px;
        border-bottom: 1px dotted #000;
        text-align: center;
    }

    /* ===== العنوان ===== */
    .doc-kind {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        margin: 14px 0 2px;
    }

    .subject {
        text-align: center;
        font-size: 16px;
        font-weight: bold;
        margin: 6px 0 8px;
    }

    .subject span {
        text-decoration: underline;
    }

    .draft-badge {
        display: inline-block;
        border: 2px solid #b00;
        color: #b00;
        font-size: 13px;
        font-weight: bold;
        padding: 0 10px;
        margin-right: 8px;
        vertical-align: middle;
    }

    .preamble {
        text-align: justify;
        text-indent: 2em;
        margin: 0 0 10px;
        font-size: 15px;
    }

    /* ===== الجدول ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0 6px;
        page-break-inside: auto;
    }

    thead {
        display: table-header-group;
    }

    tr {
        page-break-inside: avoid;
    }

    th,
    td {
        border: 1px solid #000;
        padding: 3px 4px;
        text-align: center;
        vertical-align: middle;
        font-size: 12.5px;
        line-height: 1.4;
    }

    th {
        background: #e6e6e6;
        font-weight: bold;
    }

    td.name {
        text-align: right;
        white-space: nowrap;
    }

    .count-line {
        font-size: 14px;
        margin: 4px 0 0;
    }

    /* ===== التواقيع ===== */
    .signatures {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        margin-top: 40px;
        page-break-inside: avoid;
    }

    .signature {
        flex: 1;
        text-align: center;
        font-size: 14px;
        font-weight: bold;
    }

    .signature .space {
        height: 45px;
    }

    .signature .name {
        font-weight: normal;
        min-height: 1.6em;
    }

    /* ===== صورة منه ===== */
    .copies {
        margin-top: 28px;
        font-size: 13px;
        page-break-inside: avoid;
    }

    .copies .title {
        font-weight: bold;
        text-decoration: underline;
    }

    .copies ul {
        margin: 2px 0 0;
        padding-right: 20px;
        list-style: '- ';
    }

    .print-meta {
        margin-top: 16px;
        font-size: 10px;
        color: #555;
        text-align: left;
    }

    /* ===== أزرار الشاشة ===== */
    .toolbar {
        position: fixed;
        top: 16px;
        left: 16px;
        display: flex;
        gap: 8px;
        z-index: 999;
    }

    .toolbar button,
    .toolbar a {
        font-family: inherit;
        font-size: 14px;
        padding: 6px 16px;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        color: #fff;
        background: #1f5f3f;
    }

    .toolbar a {
        background: #666;
    }

    @media screen {
        html {
            background: #ddd;
        }

        body {
            margin: 20px auto;
            box-shadow: 0 0 8px rgba(0, 0, 0, .25);
            min-height: 29.7cm;
        }
    }

    @media print {
        .toolbar {
            display: none !important;
        }

        body {
            padding: 0;
            max-width: none;
        }

        th {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
