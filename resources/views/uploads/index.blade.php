<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CSV Upload System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Loading skeleton styles */
        @keyframes shimmer {
            0% { background-position: -468px 0; }
            100% { background-position: 468px 0; }
        }
        .skeleton {
            animation: shimmer 1.2s ease-in-out infinite;
            background: linear-gradient(to right, #f0f0f0 8%, #e0e0e0 18%, #f0f0f0 33%);
            background-size: 800px 104px;
        }
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3b82f6;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="container mx-auto px-4 max-w-6xl">
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">CSV Upload System</h1>
            
            <!-- Alert Container (for dynamic messages) -->
            <div id="alert-container"></div>

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4" role="alert">
                    <span class="block sm:inline">{{ session('info') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('uploads.store') }}" method="POST" enctype="multipart/form-data" class="mb-6" id="upload-form">
                @csrf
                <div 
                    id="drop-zone"
                    class="border-2 border-dashed border-gray-300 rounded-lg p-8 bg-gray-50 flex items-center justify-between transition-colors hover:border-blue-400 hover:bg-blue-50"
                >
                    <div class="flex-1">
                        <label for="csv_file" class="cursor-pointer">
                            <input 
                                type="file" 
                                name="csv_file" 
                                id="csv_file" 
                                accept=".csv,.txt"
                                style="position: absolute; opacity: 0; width: 0; height: 0;"
                            >
                            <span id="file-name" class="text-gray-600">Select file/Drag and drop</span>
                        </label>
                    </div>
                    <button 
                        type="submit"
                        id="upload-btn"
                        class="bg-white border-2 border-gray-900 text-gray-900 font-semibold py-2 px-8 rounded hover:bg-gray-100 transition flex items-center gap-2"
                    >
                        <span id="upload-btn-text">Upload File</span>
                        <div id="upload-spinner" class="spinner hidden"></div>
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Recent Uploads</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="uploads-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">File Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="uploads-body">
                        <!-- Loading Skeleton (hidden by default) -->
                        <tr id="loading-skeleton" class="hidden">
                            <td class="px-6 py-4" colspan="3">
                                <div class="space-y-3">
                                    <div class="skeleton h-4 rounded w-3/4"></div>
                                    <div class="skeleton h-4 rounded w-1/2"></div>
                                    <div class="skeleton h-4 rounded w-5/6"></div>
                                </div>
                            </td>
                        </tr>
                        
                        @forelse($uploads as $upload)
                            <tr data-upload-id="{{ $upload->id }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $upload->created_at->format('n-j-y g:ia') }}
                                    <br>
                                    <span class="text-xs text-gray-500">({{ $upload->created_at->diffForHumans() }})</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $upload->original_filename }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="status-badge px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        @if($upload->status === 'completed') bg-green-100 text-green-800
                                        @elseif($upload->status === 'processing') bg-blue-100 text-blue-800
                                        @elseif($upload->status === 'failed') bg-red-100 text-red-800
                                        @else bg-yellow-100 text-yellow-800
                                        @endif">
                                        {{ ucfirst($upload->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No uploads yet. Upload a CSV file to get started.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // State management
        const state = {
            isUploading: false,
            isFetching: false,
            retryCount: 0,
            maxRetries: 3
        };

        // Drag and drop functionality
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('csv_file');
        const fileNameDisplay = document.getElementById('file-name');

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Highlight drop zone when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.add('border-blue-500', 'bg-blue-100');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.remove('border-blue-500', 'bg-blue-100');
            }, false);
        });

        // Handle dropped files
        dropZone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileNameDisplay.textContent = files[0].name;
            }
        }, false);

        // Handle file selection via click
        fileInput.addEventListener('change', (e) => {
            if (e.target.files && e.target.files.length > 0) {
                fileNameDisplay.textContent = e.target.files[0].name;
            } else {
                fileNameDisplay.textContent = 'Select file/Drag and drop';
            }
        });

        // Utility: Show alert
        function showAlert(message, type = 'error') {
            const container = document.getElementById('alert-container');
            const colorClasses = {
                'error': 'bg-red-100 border-red-400 text-red-700',
                'success': 'bg-green-100 border-green-400 text-green-700',
                'info': 'bg-blue-100 border-blue-400 text-blue-700'
            };
            
            const alert = document.createElement('div');
            alert.className = `${colorClasses[type]} border px-4 py-3 rounded mb-4`;
            alert.innerHTML = `<span class="block sm:inline">${message}</span>`;
            container.innerHTML = '';
            container.appendChild(alert);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => alert.remove(), 5000);
        }

        // Form validation and submission handling
        document.getElementById('upload-form').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('csv_file');
            const uploadBtn = document.getElementById('upload-btn');
            const uploadBtnText = document.getElementById('upload-btn-text');
            const uploadSpinner = document.getElementById('upload-spinner');
            
            if (!fileInput.files || fileInput.files.length === 0) {
                e.preventDefault();
                showAlert('Please select a CSV file to upload.', 'error');
                return false;
            }
            
            // Check file size (50MB limit)
            const maxSize = 50 * 1024 * 1024; // 50MB
            if (fileInput.files[0].size > maxSize) {
                e.preventDefault();
                showAlert('File size exceeds 50MB limit.', 'error');
                return false;
            }
            
            // Show loading state
            if (!state.isUploading) {
                state.isUploading = true;
                uploadBtn.disabled = true;
                uploadBtnText.textContent = 'Uploading...';
                uploadSpinner.classList.remove('hidden');
            }
        });

        // Fetch upload status with error handling and retry logic
        async function fetchUploadStatus() {
            if (state.isFetching) return; // Prevent concurrent requests
            
            state.isFetching = true;
            const skeleton = document.getElementById('loading-skeleton');
            
            try {
                const response = await fetch('{{ route('uploads.status') }}', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                const uploads = result.data || [];
                
                // Reset retry count on success
                state.retryCount = 0;
                
                const tbody = document.getElementById('uploads-body');
                const existingRows = tbody.querySelectorAll('tr[data-upload-id]');
                
                // Check for new uploads
                const existingIds = Array.from(existingRows).map(r => r.getAttribute('data-upload-id'));
                const newUploads = uploads.filter(u => !existingIds.includes(String(u.id)));
                
                if (newUploads.length > 0) {
                    // Reload page to show new uploads
                    location.reload();
                    return;
                }
                
                // Update existing rows
                uploads.forEach(upload => {
                    const row = document.querySelector(`tr[data-upload-id="${upload.id}"]`);
                    if (row) {
                        const statusBadge = row.querySelector('.status-badge');
                        if (statusBadge) {
                            // Update badge color and text
                            const statusColors = {
                                'completed': 'bg-green-100 text-green-800',
                                'processing': 'bg-blue-100 text-blue-800',
                                'failed': 'bg-red-100 text-red-800',
                                'queued': 'bg-yellow-100 text-yellow-800'
                            };
                            
                            // Remove all color classes
                            statusBadge.className = 'status-badge px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full';
                            
                            // Add appropriate color class
                            statusBadge.className += ' ' + (statusColors[upload.status] || 'bg-gray-100 text-gray-800');
                            
                            // Update text
                            statusBadge.textContent = upload.status.charAt(0).toUpperCase() + upload.status.slice(1);
                        }
                    }
                });
                
            } catch (error) {
                console.error('Failed to fetch upload status:', error);
                state.retryCount++;
                
                if (state.retryCount >= state.maxRetries) {
                    showAlert('Unable to fetch upload status. Please refresh the page.', 'error');
                    state.retryCount = 0; // Reset for next attempt
                }
            } finally {
                state.isFetching = false;
            }
        }

        // Auto-refresh status every 3 seconds
        setInterval(fetchUploadStatus, 3000);

        // Initial fetch
        fetchUploadStatus();

        // Handle page visibility change to prevent unnecessary requests
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                fetchUploadStatus();
            }
        });
    </script>
</body>
</html>
