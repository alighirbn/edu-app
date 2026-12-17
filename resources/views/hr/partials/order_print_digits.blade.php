{{-- مشترك بين طباعة الأمر الإداري (administrative_orders/print) وأمر التصويب (correction_orders/print): شكليات الورد المعتمدة --}}
        <script>
            // الأرقام والتواريخ بالأرقام العربية (٠١٢٣...) مثل الشكلية الورقية
            (function() {
                const digits = '٠١٢٣٤٥٦٧٨٩';
                const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
                let node;
                while ((node = walker.nextNode())) {
                    if (node.parentElement.closest('.toolbar, script, style')) continue;
                    if (/[0-9]/.test(node.nodeValue)) {
                        node.nodeValue = node.nodeValue.replace(/[0-9]/g, d => digits[d]);
                    }
                }
            })();
        </script>
