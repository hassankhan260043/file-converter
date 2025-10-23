@extends('layouts.layout')

@section('title', 'Universal File Converter')

@section('content')
<div class="container mt-5">
    <h2 class="mb-4 text-center fw-bold">Universal File Converter</h2>

    {{-- Alert placeholders --}}
    <div id="alertBox" class="alert d-none"></div>

    {{-- Upload + Convert Form --}}
    <form id="convertForm" enctype="multipart/form-data">
        @csrf

        {{-- File Input --}}
        <div class="mb-3">
            <label class="form-label fw-semibold">Select File</label>
            <input type="file" name="file" id="fileInput" class="form-control" required>
        </div>

        {{-- Target Format Selector --}}
        <div class="mb-3">
            <label class="form-label fw-semibold">Convert To</label>
            <select name="to_format" id="formatSelect" class="form-select" required>
                <option disabled selected>-- Select Output Format --</option>
                <optgroup label="📄 Document Formats">
                    <option value="pdf">PDF (Portable Document Format)</option>
                    <option value="docx">DOCX (Microsoft Word)</option>
                    <option value="rtf">RTF (Rich Text Format)</option>
                    <option value="odt">ODT (OpenDocument Text)</option>
                    <option value="txt">TXT (Plain Text)</option>
                    <option value="html">HTML (Web Page)</option>
                </optgroup>
                <optgroup label="📊 Spreadsheet Formats">
                    <option value="xlsx">XLSX (Excel Spreadsheet)</option>
                    <option value="csv">CSV (Comma-Separated Values)</option>
                </optgroup>
                <optgroup label="⚙️ Data Formats">
                    <option value="xml">XML (Markup Data)</option>
                    <option value="json">JSON (Data Structure)</option>
                </optgroup>
            </select>
        </div>

        {{-- Submit Button --}}
        <button type="submit" id="convertBtn" class="btn btn-primary w-100 mt-2">
            Convert Now
        </button>
    </form>

    {{-- Progress Bar --}}
    <div class="progress mt-4 d-none" id="progressContainer" style="height: 25px;">
        <div class="progress-bar progress-bar-striped progress-bar-animated"
             id="progressBar"
             role="progressbar"
             style="width: 0%;">0%
        </div>
    </div>

    {{-- Download Section --}}
    <div id="downloadBox" class="text-center mt-4 d-none">
        <h5 class="text-success fw-semibold">✅ Conversion Complete!</h5>
        <a id="downloadLink" href="#" class="btn btn-success mt-2">Download File</a>
    </div>
</div>

{{-- AJAX + Progress Script --}}
<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById('convertForm');
    const btn = document.getElementById('convertBtn');
    const alertBox = document.getElementById('alertBox');
    const progress = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const downloadBox = document.getElementById('downloadBox');
    const downloadLink = document.getElementById('downloadLink');

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const fileInput = document.getElementById('fileInput');
        if (!fileInput.files.length) {
            showAlert('Please select a file first.', 'danger');
            return;
        }

        // Prepare form data
        const formData = new FormData(form);

        // UI feedback
        btn.disabled = true;
        btn.innerText = 'Converting...';
        progress.classList.remove('d-none');
        progressBar.style.width = '25%';
        progressBar.innerText = 'Starting...';
        alertBox.classList.add('d-none');
        downloadBox.classList.add('d-none');

        try {
            // AJAX request
            const response = await fetch("{{ route('converter.convert') }}", {
                method: "POST",
                body: formData,
            });

            // Simulate progress updates
            progressBar.style.width = '60%';
            progressBar.innerText = 'Processing...';

            if (!response.ok) {
                throw new Error('Server error during conversion.');
            }

            const blob = await response.blob();

            // Update progress to 100%
            progressBar.style.width = '100%';
            progressBar.innerText = 'Completed!';

            // Create download link
            const fileName = getFileNameFromResponse(response) || 'converted_file';
            const url = window.URL.createObjectURL(blob);
            downloadLink.href = url;
            downloadLink.download = fileName;

            setTimeout(() => {
                progress.classList.add('d-none');
                downloadBox.classList.remove('d-none');
                btn.disabled = false;
                btn.innerText = 'Convert Again';
            }, 1000);
        } catch (err) {
            showAlert(err.message, 'danger');
            btn.disabled = false;
            btn.innerText = 'Convert Now';
            progress.classList.add('d-none');
        }
    });

    function showAlert(message, type = 'info') {
        alertBox.classList.remove('d-none', 'alert-danger', 'alert-success', 'alert-info');
        alertBox.classList.add('alert-' + type);
        alertBox.innerText = message;
    }

    function getFileNameFromResponse(response) {
        const disposition = response.headers.get('Content-Disposition');
        if (disposition && disposition.includes('filename=')) {
            return disposition.split('filename=')[1].replace(/["']/g, '');
        }
        return null;
    }
});
</script>
@endsection
