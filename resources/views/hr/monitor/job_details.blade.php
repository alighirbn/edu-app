@extends('layouts.app')

@section('title', 'تفاصيل Job')

@section('content')
    <div class="container" dir="rtl">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                {{-- Header --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-info-circle"></i>
                                تفاصيل Job #{{ $job->id }}
                            </h5>
                            <a href="{{ route('hr.monitor.recalculation') }}" class="btn btn-sm btn-secondary">
                                <i class="fas fa-arrow-right"></i>
                                رجوع
                            </a>
                        </div>
                    </div>
                </div>

                {{-- معلومات أساسية --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-list"></i>
                            المعلومات الأساسية
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>معرف Job:</strong>
                                <p class="text-muted">#{{ $job->id }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Queue:</strong>
                                <p>
                                    <span class="badge badge-info">{{ $job->queue }}</span>
                                </p>
                            </div>
                            @if ($type === 'pending')
                                <div class="col-md-6 mb-3">
                                    <strong>عدد المحاولات:</strong>
                                    <p class="text-muted">{{ $job->attempts }}</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>تاريخ الإنشاء:</strong>
                                    <p class="text-muted">
                                        {{ \Carbon\Carbon::createFromTimestamp($job->created_at)->format('Y-m-d H:i:s') }}
                                    </p>
                                </div>
                                @if ($job->reserved_at)
                                    <div class="col-md-6 mb-3">
                                        <strong>بدء المعالجة:</strong>
                                        <p class="text-success">
                                            {{ \Carbon\Carbon::createFromTimestamp($job->reserved_at)->format('Y-m-d H:i:s') }}
                                        </p>
                                    </div>
                                @endif
                            @else
                                <div class="col-md-6 mb-3">
                                    <strong>تاريخ الفشل:</strong>
                                    <p class="text-danger">
                                        {{ \Carbon\Carbon::parse($job->failed_at)->format('Y-m-d H:i:s') }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Payload --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-code"></i>
                            Payload
                        </h6>
                    </div>
                    <div class="card-body">
                        @if (isset($payload['displayName']))
                            <div class="mb-3">
                                <strong>اسم الJob:</strong>
                                <p class="text-muted">{{ $payload['displayName'] }}</p>
                            </div>
                        @endif

                        @if (isset($payload['data']['command']))
                            @php
                                $command = unserialize($payload['data']['command']);
                            @endphp

                            @if (isset($command->employeeIds))
                                <div class="mb-3">
                                    <strong>عدد الموظفين:</strong>
                                    <p class="text-primary">{{ count($command->employeeIds) }} موظف</p>
                                </div>

                                <div class="mb-3">
                                    <strong>معرفات الموظفين:</strong>
                                    <div class="border rounded p-3 bg-light">
                                        <code>{{ implode(', ', array_slice($command->employeeIds, 0, 20)) }}
                                            @if (count($command->employeeIds) > 20)
                                                ... و {{ count($command->employeeIds) - 20 }} آخرين
                                            @endif
                                        </code>
                                    </div>
                                </div>
                            @endif

                            @if (isset($command->reason))
                                <div class="mb-3">
                                    <strong>السبب:</strong>
                                    <p class="text-muted">{{ $command->reason }}</p>
                                </div>
                            @endif
                        @endif

                        <div class="mb-0">
                            <button class="btn btn-sm btn-secondary" type="button" data-toggle="collapse"
                                data-target="#full-payload">
                                <i class="fas fa-eye"></i>
                                عرض Payload الكامل
                            </button>
                        </div>

                        <div class="collapse mt-3" id="full-payload">
                            <pre class="bg-light p-3 rounded"><code>{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                        </div>
                    </div>
                </div>

                {{-- Exception (للفاشلة فقط) --}}
                @if ($type === 'failed' && isset($job->exception))
                    <div class="card shadow mb-4 border-danger">
                        <div class="card-header py-3 bg-danger text-white">
                            <h6 class="m-0 font-weight-bold">
                                <i class="fas fa-exclamation-triangle"></i>
                                رسالة الخطأ
                            </h6>
                        </div>
                        <div class="card-body">
                            <pre class="text-danger mb-0"><code>{{ $job->exception }}</code></pre>
                        </div>
                    </div>

                    {{-- إجراءات للفاشلة --}}
                    <div class="card shadow mb-4">
                        <div class="card-body text-center">
                            <h6 class="mb-4">ماذا تريد أن تفعل؟</h6>

                            <form method="POST" action="{{ route('hr.monitor.retry-failed', $job->id) }}"
                                class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-lg mx-2">
                                    <i class="fas fa-redo"></i>
                                    إعادة المحاولة
                                </button>
                            </form>

                            <form method="POST" action="{{ route('hr.monitor.delete-failed', $job->id) }}"
                                class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا Job؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-lg mx-2">
                                    <i class="fas fa-trash"></i>
                                    حذف
                                </button>
                            </form>

                            <a href="{{ route('hr.monitor.recalculation') }}" class="btn btn-secondary btn-lg mx-2">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                        </div>
                    </div>
                @endif

                {{-- معلومات إضافية للمعلقة --}}
                @if ($type === 'pending')
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-info">
                                <i class="fas fa-info-circle"></i>
                                معلومات إضافية
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-clock"></i>
                                <strong>ملاحظة:</strong>
                                هذا Job في انتظار المعالجة. سيتم تنفيذه عندما يصل دوره في Queue.
                                @if ($job->reserved_at)
                                    <br>
                                    <span class="text-success">
                                        <i class="fas fa-cog fa-spin"></i>
                                        <strong>قيد المعالجة حالياً</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
