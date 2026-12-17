{{-- الإطار والعلامة المائية والترويسة. يحتاج: $number، $dateHtml (HTML: التاريخ أو فراغ للكتابة باليد) --}}
@php($cfg = config('hr.print.order'))
            <div class="frame"></div>
            <img class="watermark" src="{{ asset('images/literacy-logo.jpg') }}" alt="">

            <div class="letterhead">
                <div class="side ministry">
                    <div>{{ $cfg['ministry'] }}</div>
                    <img src="{{ asset('images/literacy-logo.jpg') }}" alt="شعار قسم محو الأمية">
                </div>

                <div class="center">
                    <div class="basmala">بسمـــــــــه تعالى</div>
                    <div>جمهورية العراق</div>
                    <img src="{{ asset('images/iraq-emblem.jpg') }}" alt="شعار جمهورية العراق">
                </div>

                <div class="side org">
                    <div class="lines">
                        @foreach ($cfg['org_lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    </div>
                    <div class="division">الشعبة: {{ $cfg['division'] }}</div>
                    <div class="ref">
                        <span>العدد:</span>
                        <span class="ref-value">{{ $number }}</span>
                        <span>التاريخ:</span>
                        <span class="ref-value">{!! $dateHtml !!}</span>
                    </div>
                </div>
            </div>
