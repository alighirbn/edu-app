<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('كتب الشكر') }}
        </h2>
    </x-slot>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h4 class="mb-0"><i class="fas fa-stamp"></i> إصدار كتاب الشكر</h4>
                    </div>

                    <div class="card-body">

                        {{-- معلومات الكتاب --}}
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> معلومات الكتاب:</h5>
                            <ul class="mb-0">
                                <li><strong>العنوان:</strong> {{ $letter->title }}</li>
                                <li><strong>النوع:</strong>
                                    {{ $letter->type === 'individual' ? 'فردي' : 'جماعي' }}
                                </li>
                                <li><strong>التصنيف:</strong>
                                    {{ $letter->letter_category === 'regular' ? 'اعتيادي' : 'رئيس الوزراء' }}
                                </li>
                                <li><strong>السنة:</strong> {{ $letter->year }}</li>
                                @if($letter->type === 'individual')
                                    <li><strong>عدد الموظفين:</strong> {{ $letter->employees->count() }}</li>
                                @endif
                                <li><strong>الحالة الحالية:</strong>
                                    <span class="badge badge-warning">معلق (في الصادرة)</span>
                                </li>
                            </ul>
                        </div>

                        <hr>

                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> تنبيه مهم:</h6>
                            <p class="mb-0">
                                الرجاء إدخال رقم وتاريخ الكتاب كما وردا من الصادرة بدقة.
                                هذه المعلومات ستكون ثابتة ولا يمكن تغييرها بعد الإصدار.
                            </p>
                        </div>

                        <form action="{{ route('hr.appreciation-letters.issue', $letter->id) }}" method="POST">
                            @csrf

                            {{-- رقم الكتاب --}}
                            <div class="form-group">
                                <label for="letter_number" class="required">رقم الكتاب</label>

                                <input type="text"
                                    class="form-control @error('letter_number') is-invalid @enderror"
                                    id="letter_number" name="letter_number"
                                    value="{{ old('letter_number') }}" placeholder="مثال: ش/1234/2025"
                                    required autofocus>

                                @error('letter_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="form-text text-muted">
                                    أدخل رقم الكتاب كما هو موضح في الكتاب الصادر.
                                </small>
                            </div>

                            {{-- تاريخ الكتاب --}}
                            <div class="form-group">
                                <label for="letter_date" class="required">تاريخ الكتاب</label>

                                <input type="date"
                                    class="form-control @error('letter_date') is-invalid @enderror"
                                    id="letter_date" name="letter_date"
                                    value="{{ old('letter_date', date('Y-m-d')) }}" required>

                                @error('letter_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="form-text text-muted">
                                    تاريخ الكتاب كما هو مكتوب في الكتاب الصادر.
                                </small>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-info btn-lg btn-block">
                                        <i class="fas fa-check-circle"></i> إصدار الكتاب
                                    </button>
                                </div>

                                <div class="col-md-6">
                                    <a href="{{ route('hr.appreciation-letters.show', $letter->id) }}"
                                        class="btn btn-secondary btn-lg btn-block">
                                        <i class="fas fa-times"></i> إلغاء
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i>
                                    تاريخ الإنشاء: {{ $letter->created_at->format('Y-m-d') }}
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- قائمة الموظفين (للكتب الفردية فقط) --}}
                @if($letter->type === 'individual')
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-users"></i>
                                الموظفين في الكتاب ({{ $letter->employees->count() }})
                            </h5>
                        </div>

                        <div class="card-body">
                            @if($letter->employees->count() > 100)
                                <div class="alert alert-warning alert-sm mb-2">
                                    <i class="fas fa-info-circle"></i>
                                    <small>يتم عرض أول 100 موظف فقط. للاطلاع على القائمة الكاملة، راجع صفحة التفاصيل.</small>
                                </div>
                            @endif
                            <div class="list-group" style="max-height: 300px; overflow-y: auto;">
                                @foreach ($letter->employees as $employee)
                                    <div class="list-group-item list-group-item-action">

                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">{{ $employee->full_name }}</h6>
                                            <small>{{ $employee->job_number }}</small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>

    <style>
        .required::after {
            content: " *";
            color: red;
        }

        .list-group-item {
            transition: background-color 0.2s;
        }

        .list-group-item:hover {
            background-color: #f8f9fa;
        }

        html.dark-mode .list-group-item:hover {
            background-color: var(--bg-tertiary);
        }
    </style>

    <script>
        $(document).ready(function() {

            $('form').submit(function(e) {

                const number = $('#letter_number').val().trim();

                if (number === '') {
                    e.preventDefault();
                    alert('الرجاء إدخال رقم الكتاب');
                    $('#letter_number').focus();
                    return false;
                }

                return confirm('هل أنت متأكد من رقم وتاريخ الكتاب؟ لن يمكن التعديل بعد الإصدار.');
            });

        });
    </script>
</x-app-layout>
