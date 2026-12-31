{{-- مشترك بين طباعة الأمر الإداري (administrative_orders/print) وأمر التصويب (correction_orders/print): شكليات الورد المعتمدة --}}
        <style>
            /* هامش 7mm حتى الطابعة (اللي ما تطبع لحافة الورقة) ما تدفع الصفحة لورقة ثانية فارغة */
            @page cover {
                size: A4 portrait;
                margin: 7mm;
            }

            @page annex {
                size: A4 landscape;
                margin: 1.2cm 1.2cm 1.4cm;
            }

            * {
                box-sizing: border-box;
            }

            html {
                background: #ddd;
            }

            body {
                margin: 0;
                font-family: 'Simplified Arabic', 'Traditional Arabic', 'Times New Roman', serif;
                direction: rtl;
                color: #000;
                background: #ddd;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sheet {
                background: #fff;
                margin: 20px auto;
                box-shadow: 0 0 8px rgba(0, 0, 0, .25);
            }

            /* ===== صفحة الأمر (عمودية) ===== */
            .cover {
                page: cover;
                position: relative;
                width: 196mm;
                height: 281mm;
                overflow: hidden;
                padding: 0.75cm 0.85cm 0.5cm;
                break-after: page;
                display: flex;
                flex-direction: column;
            }

            /* إطار الصفحة: خط رفيع-سميك-رفيع */
            .cover .frame {
                position: absolute;
                inset: 0.15cm;
                border: 5px double #000;
                outline: 1px solid #000;
                outline-offset: 3px;
                pointer-events: none;
            }

            .cover .watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                width: 12.5cm;
                transform: translate(-50%, -42%);
                opacity: .13;
                pointer-events: none;
            }

            .cover>*:not(.frame):not(.watermark) {
                position: relative;
            }

            .letterhead {
                display: grid;
                grid-template-columns: 1fr 4.6cm 1fr;
                align-items: end;
                font-family: 'PT Bold Heading', 'Arial', sans-serif;
                font-weight: bold;
            }

            .letterhead .side {
                align-self: stretch;
                display: flex;
                flex-direction: column;
                /* الخط الرمادي (7px) وتحته خط أسود (1px) كخلفيات: box-shadow كان يطلع خط رفيع عمودي بحافة العمود بالطباعة */
                padding-bottom: 16px;
                background:
                    linear-gradient(#777, #777) left 0 bottom 1px / 100% 7px no-repeat,
                    linear-gradient(#000, #000) left 0 bottom 0 / 100% 1px no-repeat;
            }

            /* "وزارة التربية" بالوسط وتحتها الشعار بالوسط، والشعار يملأ المسافة لحد الخط */
            .letterhead .ministry {
                align-items: center;
                text-align: center;
                font-size: 23px;
                line-height: 1.4;
            }

            .letterhead .ministry img {
                width: 3.7cm;
                margin: auto 0;
                padding-top: 6px;
            }

            .letterhead .center {
                text-align: center;
                font-size: 12px;
                line-height: 1.5;
            }

            .letterhead .center .basmala {
                font-family: 'Diwani Bent', 'Traditional Arabic', serif;
                font-size: 13px;
            }

            .letterhead .center img {
                display: block;
                width: 3.6cm;
                margin: 2px auto 0;
            }

            .letterhead .org {
                font-size: 18px;
                line-height: 1.8;
            }

            .letterhead .org .lines {
                text-align: center;
                font-size: 21px;
                line-height: 1.7;
                margin-bottom: 4px;
            }

            .letterhead .org .division {
                font-size: 15px;
                white-space: nowrap;
                margin-bottom: 2px;
            }

            .letterhead .org .ref {
                display: grid;
                grid-template-columns: auto 1fr;
                column-gap: 8px;
            }

            .letterhead .org .ref-value {
                text-align: center;
                font-family: 'Simplified Arabic', serif;
            }

            /* literacy-logo.jpg بحافته اليسرى والعليا خط رفيع: نقص الحواف حتى ما يطلع جنب الشعار */
            .letterhead img,
            .cover .watermark {
                clip-path: inset(4px);
            }

            .title {
                text-align: center;
                font-size: 18pt;
                font-weight: bold;
                line-height: 1.35;
                margin: 26px 0 18px;
            }


            .preamble {
                font-size: 14pt;
                line-height: 2;
                text-align: justify;
                text-indent: 2em;
                margin: 0 0.25cm;
            }

            .attachments {
                margin: 34px 0 0;
                font-size: 14pt;
            }

            .attachments .label {
                font-size: 16pt;
                font-weight: bold;
            }

            .attachments b {
                font-weight: bold;
            }

            .signatory {
                align-self: flex-end;
                min-width: 7cm;
                margin: 60px 0 0 1.2cm;
                text-align: center;
                font-size: 16pt;
                font-weight: bold;
                line-height: 1.35;
            }

            /* مجال للتوقيع والختم فوق اسم المدير العام (كل الأوامر الإدارية عدا أمر التصويب) */
            .signatory.sign-space {
                margin-top: 3cm;
            }

            .signatory .name {
                font-size: 18pt;
            }

            /* كل سطر من الصفة بسطر لحاله بدون التفاف (المدير العام / تحتها نائب رئيس مجلس محو الامية) والمربع يتوسع له */
            .signatory .sign-title {
                white-space: pre;
            }

            .copies {
                margin-top: auto;
                font-family: 'Arial', sans-serif;
                font-size: 10pt;
                line-height: 1.45;
            }

            .copies .label {
                font-weight: bold;
                text-decoration: underline;
            }

            .copies ul {
                margin: 0;
                padding-right: 22px;
                list-style: '❖ ';
            }

            .cover.no-frame .frame {
                display: none;
            }

            .preamble b {
                font-weight: bold;
            }

            .attachments.inline .label {
                display: inline;
                font-size: 14pt;
            }

            /* لجنة الترقية والترفيع: 4 تواقيع بصف واحد */
            .committee {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
                margin: 44px 0 0;
                text-align: center;
                line-height: 1.35;
            }

            /* مجال لتواقيع اللجنة فوق أسمائهم (المحضر) */
            .committee.sign-space {
                margin-top: 2cm;
            }

            .committee .name {
                font-size: 14pt;
                font-weight: bold;
            }

            .committee .role {
                font-size: 12pt;
            }

            td.letters.wrap {
                white-space: normal;
                text-align: right;
            }

            /* ===== الجدول المرفق (عرضي) ===== */
            .annex {
                page: annex;
                width: 297mm;
                padding: 1.2cm;
            }

            .annex-head {
                text-align: center;
                font-weight: bold;
                font-size: 15px;
                line-height: 1.7;
                margin-bottom: 8px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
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
                padding: 3px 5px;
                text-align: center;
                vertical-align: middle;
                font-size: 13px;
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

            td.letters {
                white-space: nowrap;
                font-size: 12px;
            }






            .print-meta {
                margin-top: 14px;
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

            @media print {

                html,
                body {
                    background: #fff;
                }

                .toolbar {
                    display: none !important;
                }

                .sheet {
                    margin: 0;
                    box-shadow: none;
                }

                .annex {
                    width: auto;
                    padding: 0;
                    break-before: page;
                }
            }
        </style>
