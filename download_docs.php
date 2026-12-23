<?php
$baseDir = __DIR__ . '/';

// Handle direct download requests
if (isset($_GET['download'])) {
    $type = $_GET['download'];

    if ($type === 'zip') {
        $file = $baseDir . 'AgriSeedHub_Complete_SourceCode.zip';
        $filename = 'AgriSeedHub_Complete_SourceCode.zip';
        $mime = 'application/zip';
    } elseif ($type === 'presentation' || $type === 'ppt') {
        $file = $baseDir . 'presentation.html';
        $filename = 'AgriSeedHub_Project_Presentation_Slides.html';
        $mime = 'text/html';
    } elseif ($type === 'md') {
        $file = $baseDir . 'PROJECT_CODE_DOCUMENTATION.md';
        $filename = 'AgriSeedHub_SourceCode_Document.md';
        $mime = 'text/markdown';
    } elseif ($type === 'txt') {
        $file = $baseDir . 'PROJECT_CODE_DOCUMENTATION.md';
        $filename = 'AgriSeedHub_SourceCode_Document.txt';
        $mime = 'text/plain';
    } elseif ($type === 'html') {
        $file = $baseDir . 'PROJECT_CODE_DOCUMENTATION.html';
        $filename = 'AgriSeedHub_SourceCode_Document.html';
        $mime = 'text/html';
    } else {
        die("Invalid download type requested.");
    }

    if (file_exists($file)) {
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    } else {
        die("File does not exist.");
    }
}

$page_title = "Download Source Code & Documentation";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Source Code Documentation - AgriSeedHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .hero { background: linear-gradient(135deg, #1b5e20, #388e3c); color: white; padding: 50px 0; }
        .download-card { border-radius: 16px; border: 0; transition: transform 0.2s, box-shadow 0.2s; }
        .download-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important; }
        .icon-circle { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 20px; }
    </style>
</head>
<body>

<div class="hero text-center mb-5">
    <div class="container">
        <h1 class="fw-bold mb-2"><i class="fa-solid fa-cloud-arrow-down me-2 text-warning"></i>Source Code Download Center</h1>
        <p class="lead mb-0 text-white-50">AgriSeedHub System - All Project Files, Database SQL & Code Documentation</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row g-4 justify-content-center">
        <!-- 0. Download PPT Presentation Slides Deck -->
        <div class="col-md-6 col-lg-4">
            <div class="card download-card shadow-sm h-100 p-4 text-center bg-white border-2 border-success">
                <div class="icon-circle bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <span class="badge bg-success mb-2 align-self-center">Review & Viva Ready</span>
                <h5 class="fw-bold mb-2">PPT Presentation Deck</h5>
                <p class="text-muted small mb-4">Complete 12-slide interactive presentation with Tanglish speaker scripts, diagrams, and PDF export.</p>
                <div class="d-grid gap-2 mt-auto">
                    <a href="presentation.html" target="_blank" class="btn btn-success fw-bold py-2">
                        <i class="fa-solid fa-play me-1"></i> Open & Present Slides
                    </a>
                    <a href="download_docs.php?download=presentation" class="btn btn-outline-success fw-bold py-2">
                        <i class="fa-solid fa-download me-1"></i> Download File (.html)
                    </a>
                </div>
            </div>
        </div>

        <!-- 1. Download Markdown Document -->
        <div class="col-md-6 col-lg-3">
            <div class="card download-card shadow-sm h-100 p-4 text-center bg-white">
                <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-file-code"></i>
                </div>
                <h5 class="fw-bold mb-2">Markdown Doc (.md)</h5>
                <p class="text-muted small mb-4">Complete project code formatted with topics and syntax highlighting in a single document.</p>
                <a href="download_docs.php?download=md" class="btn btn-primary mt-auto fw-bold py-2">
                    <i class="fa-solid fa-download me-1"></i> Download .MD
                </a>
            </div>
        </div>

        <!-- 2. Download Text Document -->
        <div class="col-md-6 col-lg-3">
            <div class="card download-card shadow-sm h-100 p-4 text-center bg-white">
                <div class="icon-circle bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
                <h5 class="fw-bold mb-2">Plain Text (.txt)</h5>
                <p class="text-muted small mb-4">All source code files exported as a single readable and printable text document.</p>
                <a href="download_docs.php?download=txt" class="btn btn-success mt-auto fw-bold py-2">
                    <i class="fa-solid fa-download me-1"></i> Download .TXT
                </a>
            </div>
        </div>

        <!-- 3. Download Full Project ZIP -->
        <div class="col-md-6 col-lg-3">
            <div class="card download-card shadow-sm h-100 p-4 text-center bg-white">
                <div class="icon-circle bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-file-zipper"></i>
                </div>
                <h5 class="fw-bold mb-2">Complete ZIP Archive</h5>
                <p class="text-muted small mb-4">All project folders, PHP scripts, SQL database, CSS, JS, and documentation in a compressed ZIP.</p>
                <a href="download_docs.php?download=zip" class="btn btn-warning text-dark mt-auto fw-bold py-2">
                    <i class="fa-solid fa-file-zipper me-1"></i> Download .ZIP
                </a>
            </div>
        </div>

        <!-- 4. Interactive Browser Viewer & Print -->
        <div class="col-md-6 col-lg-3">
            <div class="card download-card shadow-sm h-100 p-4 text-center bg-white">
                <div class="icon-circle bg-info bg-opacity-10 text-info">
                    <i class="fa-solid fa-laptop-code"></i>
                </div>
                <h5 class="fw-bold mb-2">Interactive Viewer</h5>
                <p class="text-muted small mb-4">Read full code in browser with dark theme code viewer, copy-to-clipboard buttons, and PDF printing.</p>
                <a href="PROJECT_CODE_DOCUMENTATION.html" target="_blank" class="btn btn-info text-white mt-auto fw-bold py-2">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Viewer
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Links -->
    <div class="text-center mt-5">
        <a href="admin/index.php" class="btn btn-outline-secondary me-2"><i class="fa-solid fa-gauge me-1"></i> Admin Panel</a>
        <a href="farmer/index.php" class="btn btn-outline-secondary me-2"><i class="fa-solid fa-user me-1"></i> Farmer Portal</a>
        <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-house me-1"></i> Home Page</a>
    </div>
</div>

</body>
</html>
