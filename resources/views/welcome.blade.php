<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excel Comparison Tool</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        #loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            z-index: 9999;
        }

        .spinner-container {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }
    </style>
</head>

<body>
    <!-- Add loading overlay -->
    <div id="loading">
        <div class="spinner-container">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-2">Processing files, please wait...</div>
        </div>
    </div>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Excel File Comparison</h4>
                    </div>
                    <div class="card-body">
                        @if ($comparision_done)
                            <div class="alert alert-success">
                                <strong>Comparison Completed!</strong> You can download the result below.
                            </div>
                            <a href="{{ url('excel_download', $name) }}" class="btn btn-success">Download Result</a>
                        @else
                            <form id="compareForm" action="{{ route('import.excel') }}" method="POST"
                                enctype="multipart/form-data">
                                @csrf

                                <div class="mb-3">
                                    <label for="file1" class="form-label">First Excel File</label>
                                    <input type="file" class="form-control" id="file1" name="file1"
                                        accept=".xlsx,.xls" required>
                                </div>

                                <div class="mb-3">
                                    <label for="file2" class="form-label">Second Excel File</label>
                                    <input type="file" class="form-control" id="file2" name="file2"
                                        accept=".xlsx,.xls" required>
                                </div>

                                <button type="submit" class="btn btn-primary">Upload and compare</button>
                            </form>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger mt-3">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if (session('success'))
                            <div class="alert alert-success mt-3">
                                {{ session('success') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Add JavaScript for form submission -->
    <script>
        document.getElementById('compareForm').addEventListener('submit', function() {
            document.getElementById('loading').style.display = 'block';
        });
    </script>
</body>

</html>
