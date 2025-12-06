<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('*A'5JD 'DH8JA)') }} #{{ $job->id }}
        </h2>
    </x-slot>

    <div class="container-fluid" dir="rtl">
        {{-- Header --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-info-circle text-primary"></i>
                            *A'5JD 'DH8JA) #{{ $job->id }}
                        </h2>
                        <p class="text-muted">
                            @if($type === 'failed')
                                <span class="badge badge-danger">
                                    <i class="fas fa-exclamation-triangle"></i> H8JA) A'4D)
                                </span>
                            @else
                                <span class="badge badge-warning">
                                    <i class="fas fa-clock"></i> H8JA) E9DB)
                                </span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('hr.monitor.recalculation') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-right"></i> 'D9H/) DDE1'B()
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- E9DHE'* #3'3J) --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-database"></i>
                            E9DHE'* #3'3J)
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <tbody>
                                <tr>
                                    <th width="180">1BE 'DH8JA)</th>
                                    <td><code class="text-primary">#{{ $job->id }}</code></td>
                                </tr>
                                @if(isset($job->uuid))
                                <tr>
                                    <th>UUID</th>
                                    <td><code class="text-muted">{{ $job->uuid }}</code></td>
                                </tr>
                                @endif
                                <tr>
                                    <th>'3E 'DH8JA)</th>
                                    <td>
                                        <strong>{{ $payload['displayName'] ?? 'Unknown' }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Queue</th>
                                    <td><span class="badge badge-info">{{ $job->queue }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header {{ $type === 'failed' ? 'bg-danger' : 'bg-warning' }} text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt"></i>
                            'D*HBJ* H'D-'D)
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <tbody>
                                @if($type === 'failed')
                                    <tr>
                                        <th width="180">*'1J. 'DA4D</th>
                                        <td>
                                            <strong class="text-danger">
                                                {{ \Carbon\Carbon::parse($job->failed_at)->format('Y-m-d H:i:s') }}
                                            </strong>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>EF0</th>
                                        <td>
                                            <span class="badge badge-danger">
                                                {{ \Carbon\Carbon::parse($job->failed_at)->diffForHumans() }}
                                            </span>
                                        </td>
                                    </tr>
                                @else
                                    <tr>
                                        <th width="180">*'1J. 'D%F4'!</th>
                                        <td>
                                            {{ \Carbon\Carbon::createFromTimestamp($job->created_at)->format('Y-m-d H:i:s') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>EF0</th>
                                        <td>
                                            <span class="badge badge-info">
                                                {{ \Carbon\Carbon::createFromTimestamp($job->created_at)->diffForHumans() }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>'DE-'HD'*</th>
                                        <td>
                                            <span class="badge badge-{{ $job->attempts > 0 ? 'warning' : 'success' }}">
                                                {{ $job->attempts }}
                                            </span>
                                        </td>
                                    </tr>
                                    @if($job->reserved_at)
                                    <tr>
                                        <th>E-,H2) EF0</th>
                                        <td>
                                            {{ \Carbon\Carbon::createFromTimestamp($job->reserved_at)->format('Y-m-d H:i:s') }}
                                        </td>
                                    </tr>
                                    @endif
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payload Details --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-code"></i>
                            Payload - E-*HI 'DH8JA)
                        </h5>
                    </div>
                    <div class="card-body">
                        @if(isset($payload['data']['command']))
                            <h6 class="text-primary">
                                <i class="fas fa-terminal"></i>
                                Command:
                            </h6>
                            <pre class="bg-light p-3 border rounded mb-3"><code>{{ $payload['data']['command'] }}</code></pre>
                        @endif

                        <h6 class="text-primary">
                            <i class="fas fa-file-code"></i>
                            Full Payload:
                        </h6>
                        <pre class="bg-light p-3 border rounded" style="max-height: 400px; overflow-y: auto;"><code>{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                    </div>
                </div>
            </div>
        </div>

        {{-- Exception (DDH8'&A 'DA'4D) AB7) --}}
        @if($type === 'failed' && isset($job->exception))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-bug"></i>
                            Exception - *A'5JD 'D.7#
                        </h5>
                    </div>
                    <div class="card-body">
                        <pre class="bg-light p-3 border border-danger rounded text-danger" style="max-height: 500px; overflow-y: auto; white-space: pre-wrap; font-size: 0.9rem;">{{ $job->exception }}</pre>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Actions --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-tools"></i>
                            'D%,1'!'* 'DE*'-)
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($type === 'failed')
                            <div class="alert alert-warning mb-3">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>'F*('G:</strong> G0G 'DH8JA) A4D* AJ 'D*FAJ0. JECFC %9'/) 'DE-'HD) #H -0AG' FG'&J'K.
                            </div>

                            <form action="{{ route('hr.monitor.retry-failed', $job->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('GD *1J/ %9'/) E-'HD) G0G 'DH8JA)')">
                                    <i class="fas fa-redo"></i>
                                    %9'/) 'DE-'HD)
                                </button>
                            </form>

                            <form action="{{ route('hr.monitor.delete-failed', $job->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-lg" onclick="return confirm('GD *1J/ -0A G0G 'DH8JA) FG'&J'K\n\nED'-8): DF **ECF EF '3*1,'9G' (9/ 'D-0A.')">
                                    <i class="fas fa-trash"></i>
                                    -0A FG'&J'K
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle"></i>
                                <strong>E9DHE):</strong>
                                G0G 'DH8JA) E9DB) AJ Queue HAJ 'F*8'1 'DE9'D,). 3J*E E9'D,*G' *DB'&J'K (H'37) 'D@ Worker.
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-terminal"></i>
                                    *#C/ EF *4:JD Queue Worker: <code>php artisan queue:work</code>
                                </small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        code {
            color: #e83e8c;
            background-color: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
        }
        pre {
            margin-bottom: 0;
            font-size: 0.875rem;
        }
        pre code {
            background-color: transparent;
            padding: 0;
        }
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .card-header h5 {
            font-size: 1.1rem;
        }
    </style>

</x-app-layout>
