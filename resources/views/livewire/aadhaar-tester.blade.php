<div class="container-fluid">
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">Aadhaar Helper Live Tester</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="aadhaar">Aadhaar Number</label>
                        <input type="text" class="form-control" id="aadhaar" wire:model.defer="aadhaar" placeholder="Enter 12 digit Aadhaar">
                    </div>
                    
                    <div class="mt-3">
                        <button class="btn btn-info" wire:click="validateAadhaar">Validate Format</button>
                        <button class="btn btn-primary" wire:click="checkDuplicate">Check Duplicate</button>
                        <button class="btn btn-warning" wire:click="checkRevertedDuplicate">Check Reverted Duplicate</button>
                    </div>

                    <div wire:loading class="mt-3 text-primary">
                        <i class="fas fa-spinner fa-spin"></i> Processing...
                    </div>
                </div>

                <div class="col-md-6">
                    @if($responseType)
                        <div class="card bg-light">
                            <div class="card-header">
                                <strong>Result:</strong> {{ $responseType }}
                            </div>
                            <div class="card-body">
                                @if(is_array($response))
                                    <pre>@json($response, JSON_PRETTY_PRINT)</pre>
                                @else
                                    <pre>{{ var_export($response, true) }}</pre>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
