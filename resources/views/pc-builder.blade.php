@extends('layouts.app')

@section('title', 'PC Builder')

@section('content')
@include('partials.page-header', ['title' => 'PC Builder'])

<div class="row g-4">
    <div class="col-lg-4">
        <form id="pcForm" class="card jo-pcb-form" autocomplete="off">
            <div class="card-header fw-semibold"><i class="bi bi-sliders"></i> Your needs</div>
            <div class="card-body vstack gap-3">
                <div>
                    <label for="pcBudget" class="form-label fw-semibold">Budget (JOD)</label>
                    <input type="number" class="form-control" id="pcBudget" name="budget" min="50" max="100000" step="10" value="800" required>
                </div>

                <div>
                    <label for="pcUse" class="form-label fw-semibold">Main use</label>
                    <select class="form-select" id="pcUse" name="use">
                        @foreach($uses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-12 col-sm-4 col-lg-12 col-xl-4">
                        <label for="pcCondition" class="form-label fw-semibold">Condition</label>
                        <select class="form-select" id="pcCondition" name="condition">
                            <option value="any">Any</option>
                            <option value="new">New only</option>
                            <option value="used">Used only</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-4 col-lg-6 col-xl-4">
                        <label for="pcCpu" class="form-label fw-semibold">CPU</label>
                        <select class="form-select" id="pcCpu" name="cpu_brand">
                            <option value="any">Any</option>
                            <option value="intel">Intel</option>
                            <option value="amd">AMD</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-4 col-lg-6 col-xl-4">
                        <label for="pcGpu" class="form-label fw-semibold">GPU</label>
                        <select class="form-select" id="pcGpu" name="gpu_brand">
                            <option value="any">Any</option>
                            <option value="nvidia">NVIDIA</option>
                            <option value="amd">AMD</option>
                            <option value="integrated">No graphics card</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div class="form-label fw-semibold">Preferences</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($priorities as $key => $label)
                            <input type="checkbox" class="btn-check" id="pcPref-{{ $key }}" name="priorities[]" value="{{ $key }}">
                            <label class="btn btn-sm btn-outline-secondary" for="pcPref-{{ $key }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="pcNotes" class="form-label fw-semibold">Anything else? <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea class="form-control" id="pcNotes" name="notes" rows="3" maxlength="400" placeholder="e.g. I play Fortnite at 1080p, I want a white case..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" id="pcSubmit"><i class="bi bi-stars"></i> Build my PC</button>
            </div>
            <div class="jo-chat-note bg-transparent">Powered by AI using only products currently in stock. Always check compatibility before buying.</div>
        </form>
    </div>

    <div class="col-lg-8">
        <div id="pcEmpty" class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-cpu display-4 d-block mb-2"></i>
                <div class="fw-semibold">Tell me your budget and what you need</div>
                <div class="small">I'll pick compatible parts from the store's stock.</div>
            </div>
        </div>

        <div id="pcLoading" class="card d-none">
            <div class="card-body text-center py-5">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <div class="fw-semibold">Building your PC...</div>
                <div class="small text-muted">This usually takes a few seconds.</div>
            </div>
        </div>

        <div id="pcError" class="alert alert-danger d-none" role="alert"></div>

        <div id="pcResult" class="d-none">
            <div class="card mb-3">
                <div class="card-body">
                    <p class="mb-3" id="pcSummary"></p>
                    <div class="row text-center g-2">
                        <div class="col-4"><div class="small text-muted">Budget</div><div class="fw-bold" id="pcBudgetOut"></div></div>
                        <div class="col-4"><div class="small text-muted">Total</div><div class="fw-bold text-orange" id="pcTotal"></div></div>
                        <div class="col-4"><div class="small text-muted">Left</div><div class="fw-bold" id="pcLeft"></div></div>
                    </div>
                    <div class="progress mt-3" style="height: 8px;" role="progressbar" aria-label="Budget used">
                        <div class="progress-bar" id="pcBar" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <div id="pcNotices"></div>
            <div class="vstack gap-2 mb-3" id="pcParts"></div>

            <div class="d-flex flex-wrap gap-2">
                @auth
                    @unless(auth()->user()->isAdmin())
                        <form action="{{ route('pc-builder.cart') }}" method="POST" id="pcCartForm">
                            @csrf
                            <button class="btn btn-primary"><i class="bi bi-cart-plus"></i> Add all to cart</button>
                        </form>
                    @endunless
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Login to add to cart</a>
                @endauth
                <button type="button" class="btn btn-outline-secondary" id="pcAgain"><i class="bi bi-arrow-repeat"></i> Try another build</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/jo-pc-builder.js') }}"></script>
<script>joPcBuilder({ endpoint: @json(route('pc-builder.generate')) });</script>
@endpush
