<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excel File Comparison Tool</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    {{-- toastr cdns --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
</head>

<body>
    <!-- Animated background particles -->
    <div class="bg-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <!-- Loading overlay -->
    <div id="loading">
        <div class="spinner-container">
            <div class="custom-spinner"></div>
            <div class="loading-text">
                <i class="fas fa-file-excel me-2"></i>
                Processing your Excel files, please wait...
            </div>
        </div>
    </div>

    <div class="container-fluid py-5">
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10">
                <div class="card main-card">
                    <div class="card-header">
                        <h1 class="card-title">
                            <i class="fas fa-file-excel me-3"></i>
                            Excel Comparison Tool
                        </h1>
                        <p class="card-subtitle">Compare two Excel files and get detailed insights</p>
                    </div>
                    <div class="card-body">
                        @if ($file_path)
                            <div class="comparison-done">
                                <div class="text-center">
                                    <div class="mb-4">
                                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                    </div>
                                    <h3 class="text-white mb-3">Excel Compiled!</h3>
                                    <p class="text-white-50 mb-4">Your Excel files is ready to download.</p>
                                    <a class="btn-download" href="{{ url('excel_download', $name) }}"
                                        id="downloadLink1">
                                        <i class="fas fa-download"></i>
                                        Download File
                                    </a>
                                </div>
                            </div>
                        @elseif ($comparision_done)
                            <!-- Show download link if comparison is done -->
                            <div class="comparison-done">
                                <div class="text-center">
                                    <div class="mb-4">
                                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                    </div>
                                    <h3 class="text-white mb-3">Comparison Complete!</h3>
                                    <p class="text-white-50 mb-4">Your Excel files have been successfully compared.</p>
                                    <div class="d-flex justify-content-center gap-3">
                                        <a class="btn-download" href="{{ url('excel_download', $name) }}"
                                            id="downloadLink">
                                            <i class="fas fa-download"></i>
                                            Compile Results
                                        </a>
                                        <a class="btn-reset" href="{{ route('reset_results') }}">
                                            <i class="fas fa-redo"></i>
                                            Reset
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @elseif ($import_done)
                            <div class="comparison-done">
                                <div class="text-center">
                                    <div class="mb-4">
                                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                    </div>
                                    <h3 class="text-white mb-3">Import Complete!</h3>
                                    <p class="text-white-50 mb-4">Your Txt files have been successfully imported.</p>
                                    <a class="btn-download" href="{{ url('run_export_job') }}" id="downloadLink">
                                        <i class="fas fa-download"></i>
                                        Compare Files
                                    </a>
                                </div>
                            </div>
                        @else
                            <form id="compareForm" action="{{ route('import.excel') }}" method="POST"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="file-upload-container">
                                            <label class="form-label text-white fw-semibold mb-3">
                                                <i class="fas fa-file-upload me-2"></i>
                                                First Excel File
                                            </label>
                                            <div class="file-upload-wrapper"
                                                onclick="document.getElementById('file1').click()">
                                                <div class="file-upload-icon">
                                                    <i class="fas fa-cloud-upload-alt"></i>
                                                </div>
                                                <div class="file-upload-text">Choose Excel File</div>
                                                <div class="file-upload-subtext">Click to browse or drag & drop</div>
                                                <input type="file" class="file-input" id="file1" name="file1"
                                                    accept=".txt" required>
                                                <div class="file-name" id="fileName1"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="file-upload-container">
                                            <label class="form-label text-white fw-semibold mb-3">
                                                <i class="fas fa-file-upload me-2"></i>
                                                Second Excel File
                                            </label>
                                            <div class="file-upload-wrapper"
                                                onclick="document.getElementById('file2').click()">
                                                <div class="file-upload-icon">
                                                    <i class="fas fa-cloud-upload-alt"></i>
                                                </div>
                                                <div class="file-upload-text">Choose Excel File</div>
                                                <div class="file-upload-subtext">Click to browse or drag & drop</div>
                                                <input type="file" class="file-input" id="file2"
                                                    name="file2" accept=".txt" required>
                                                <div class="file-name" id="fileName2"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="vs-divider">
                                    <div class="vs-line"></div>
                                    <span class="vs-text">VS</span>
                                </div>

                                <div class="text-center">
                                    <button type="submit" class="btn-compare" id="compareBtn" disabled>
                                        <i class="fas fa-balance-scale me-2"></i>
                                        Compare Files
                                    </button>
                                </div>
                            </form>
                        @endif

                        <!-- File upload form -->

                        <!-- Error/Success messages -->
                        <div class="alert alert-danger mt-4" style="display: none;" id="errorAlert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <span id="errorMessage">An error occurred during comparison.</span>
                        </div>

                        <div class="alert alert-success mt-4" style="display: none;" id="successAlert">
                            <i class="fas fa-check-circle me-2"></i>
                            <span id="successMessage">Files compared successfully!</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // download button functionality
        $(document).ready(function() {
            $('body').on('click', '#downloadLink', function(e) {
                document.getElementById('loading').style.display = 'block';
                // Redirect after a short delay
                setTimeout(function() {
                    window.location.href = "{{ route('home') }}";
                }, 3000); // Adjust time if needed
            });
        });


        // File upload handling
        const file1Input = document.getElementById('file1');
        const file2Input = document.getElementById('file2');
        const compareBtn = document.getElementById('compareBtn');
        const fileName1 = document.getElementById('fileName1');
        const fileName2 = document.getElementById('fileName2');

        function handleFileSelect(input, fileNameDiv, wrapper) {
            // Remove the onclick from wrapper div
            wrapper.removeAttribute('onclick');

            // Only trigger click on the actual input element
            wrapper.addEventListener('click', function(e) {
                // Prevent click if clicked on the input itself
                if (e.target !== input) {
                    input.click();
                }
            });

            input.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    fileNameDiv.textContent = file.name;
                    fileNameDiv.style.display = 'block';
                    wrapper.classList.add('file-selected');

                    // Update icon and text
                    const icon = wrapper.querySelector('.file-upload-icon i');
                    const text = wrapper.querySelector('.file-upload-text');
                    const subtext = wrapper.querySelector('.file-upload-subtext');

                    icon.className = 'fas fa-check-circle';
                    text.textContent = 'File Selected';
                    subtext.textContent = 'Click to change file';
                } else {
                    fileNameDiv.style.display = 'none';
                    wrapper.classList.remove('file-selected');

                    // Reset icon and text
                    const icon = wrapper.querySelector('.file-upload-icon i');
                    const text = wrapper.querySelector('.file-upload-text');
                    const subtext = wrapper.querySelector('.file-upload-subtext');

                    icon.className = 'fas fa-cloud-upload-alt';
                    text.textContent = 'Choose Excel File';
                    subtext.textContent = 'Click to browse or drag & drop';
                }

                checkFormValidity();
            });
        }

        function checkFormValidity() {
            const file1Selected = file1Input.files.length > 0;
            const file2Selected = file2Input.files.length > 0;

            compareBtn.disabled = !(file1Selected && file2Selected);

            if (!compareBtn.disabled) {
                compareBtn.style.animation = 'pulse 2s infinite';
            } else {
                compareBtn.style.animation = 'none';
            }
        }

        // Add pulse animation for the button
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3); }
                50% { box-shadow: 0 15px 40px rgba(255, 107, 107, 0.6); }
                100% { box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3); }
            }
        `;
        document.head.appendChild(style);

        // Initialize file handlers
        handleFileSelect(file1Input, fileName1, file1Input.closest('.file-upload-wrapper'));
        handleFileSelect(file2Input, fileName2, file2Input.closest('.file-upload-wrapper'));

        // Form submission with loading
        document.getElementById('compareForm').addEventListener('submit', function(e) {
            document.getElementById('loading').style.display = 'block';
        });

        // Form submission with loading
        document.getElementById('compareForm').addEventListener('submit', function(e) {
            document.getElementById('loading').style.display = 'block';
        });

        // Drag and drop functionality
        function setupDragAndDrop(wrapper, input) {
            wrapper.addEventListener('dragover', function(e) {
                e.preventDefault();
                wrapper.style.borderColor = 'rgba(255, 255, 255, 0.8)';
                wrapper.style.background = 'rgba(255, 255, 255, 0.2)';
            });

            wrapper.addEventListener('dragleave', function(e) {
                e.preventDefault();
                wrapper.style.borderColor = 'rgba(255, 255, 255, 0.3)';
                wrapper.style.background = 'rgba(255, 255, 255, 0.1)';
            });

            wrapper.addEventListener('drop', function(e) {
                e.preventDefault();
                wrapper.style.borderColor = 'rgba(255, 255, 255, 0.3)';
                wrapper.style.background = 'rgba(255, 255, 255, 0.1)';

                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    input.files = files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }

        // Setup drag and drop for both file inputs
        setupDragAndDrop(file1Input.closest('.file-upload-wrapper'), file1Input);
        setupDragAndDrop(file2Input.closest('.file-upload-wrapper'), file2Input);
    </script>
</body>

</html>
