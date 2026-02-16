<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$id = '';
$title = '';
$client_id = '';
$opening_date = date('Y-m-d');
$closing_date = '';
$status = 'Open';
$tender_docs = [];
$is_edit = false;
$error = '';

// Fetch Clients for Dropdown
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM tenders WHERE id = ?");
    $stmt->execute([$id]);
    $tender = $stmt->fetch();

    // Fetch documents
    $docStmt = $pdo->prepare("SELECT * FROM tender_documents WHERE tender_id = ?");
    $tender_docs = $docStmt->fetchAll();

    if ($tender) {
        $title = $tender['title'];
        $client_id = $tender['client_id'];
        $closing_date = $tender['closing_date'];
        $status = $tender['status'];
    }
}

// Handle Delete Document
if (isset($_GET['delete_doc']) && isset($_GET['id'])) {
    $doc_id = $_GET['delete_doc'];
    $t_id = $_GET['id'];

    $stmt = $pdo->prepare("SELECT file_path FROM tender_documents WHERE id = ?");
    $stmt->execute([$doc_id]);
    $doc = $stmt->fetch();

    if ($doc) {
        if (file_exists('../' . $doc['file_path'])) {
            unlink('../' . $doc['file_path']);
        }
        $pdo->prepare("DELETE FROM tender_documents WHERE id = ?")->execute([$doc_id]);
    }
    echo "<script>window.location.href='tender_form.php?id=$t_id';</script>";
    exit;
}

// Handle Delete Document
if (isset($_GET['delete_doc']) && isset($_GET['id'])) {
    $doc_id = $_GET['delete_doc'];
    $t_id = $_GET['id'];

    $stmt = $pdo->prepare("SELECT file_path FROM tender_documents WHERE id = ?");
    $stmt->execute([$doc_id]);
    $doc = $stmt->fetch();

    if ($doc) {
        if (file_exists('../' . $doc['file_path'])) {
            unlink('../' . $doc['file_path']);
        }
        $pdo->prepare("DELETE FROM tender_documents WHERE id = ?")->execute([$doc_id]);
    }
    echo "<script>window.location.href='tender_form.php?id=$t_id';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Increase execution time and memory for large uploads
    ini_set('upload_max_filesize', '1024M'); // Try to set (often ignored at runtime)
    ini_set('post_max_size', '1024M');       // Try to set (often ignored at runtime)
    ini_set('memory_limit', '256M');
    set_time_limit(300); // 5 minutes

    // Check for Post Max Size Limit Error
    if (empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
        $error = "The uploaded file(s) exceed the server's maximum upload limit (1GB). Please check your php.ini settings.";
    } else {
        $title = trim($_POST['title']);
        $client_id = $_POST['client_id'];
        $opening_date = $_POST['opening_date'];
        $closing_date = $_POST['closing_date'];
        $status = $_POST['status'];

        if (empty($title) || empty($client_id) || empty($closing_date)) {
            $error = "Title, Client, and Closing Date are required.";
        } else {
            try {
                // Handle File Upload
                $doc_path_sql = "";
                $params = [];

                // Handle Multiple File Uploads
                if (isset($_FILES['tender_docs'])) {
                    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
                    $upload_dir = '../uploads/tenders/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $total_files = count($_FILES['tender_docs']['name']);

                    for ($i = 0; $i < $total_files; $i++) {
                        if ($_FILES['tender_docs']['error'][$i] == 0) {
                            $filename = $_FILES['tender_docs']['name'][$i];
                            $file_tmp = $_FILES['tender_docs']['tmp_name'][$i];
                            $file_size = $_FILES['tender_docs']['size'][$i];
                            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                            if (in_array($file_ext, $allowed) && $file_size <= 50 * 1024 * 1024) {
                                $new_filename = 'tender_' . $id . '_' . time() . "_$i." . $file_ext;
                                $dest_path = $upload_dir . $new_filename;

                                if (move_uploaded_file($file_tmp, $dest_path)) {
                                    $db_path = 'uploads/tenders/' . $new_filename;
                                    $stmt = $pdo->prepare("INSERT INTO tender_documents (tender_id, file_path) VALUES (?, ?)");
                                    $stmt->execute([$id, $db_path]);
                                }
                            }
                        }
                    }
                }

                if ($is_edit) {
                    $sql = "UPDATE tenders SET title=?, client_id=?, opening_date=?, closing_date=?, status=?";
                    $params = [$title, $client_id, $opening_date, $closing_date, $status];

                    // Removed single document path update


                    $sql .= " WHERE id=?";
                    $params[] = $id;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    logActivity($pdo, 'Update', 'Tender', "Updated Tender ID: $id ($title)");
                } else {
                    $created_by = $_SESSION['user_id'];
                    $stmt = $pdo->prepare("INSERT INTO tenders (title, client_id, opening_date, closing_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $client_id, $opening_date, $closing_date, $status, $created_by]);
                    $id = $pdo->lastInsertId();
                    logActivity($pdo, 'Create', 'Tender', "Created Tender ID: $id ($title)");
                }

                echo "<script>window.location.href='tender_details.php?id=" . ($is_edit ? $id : $pdo->lastInsertId()) . "';</script>";
                exit();

            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
} // End of else block for post max size check
?>

<div class="page-header">
    <h2>
         <?php echo $is_edit ? 'Edit Tender' : 'Create New Tender'; ?>
    </h2>
    <a href="tenders.php" class="btn btn-primary" style="background-color: var(--secondary-color);">Back to List</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
     <?php if ($error): ?>
        <div class="alert-error">
             <?php echo $error; ?>
        </div>
     <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Tender Title *</label>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>"
            placeholder="e.g. Supply of Vegetables for Q1 2026" required>
        </div>

        <div class="form-group">
            <label for="client_id">Client *</label>
            <select name="client_id" id="client_id" required>
                <option value="">-- Select Client --</option>
                 <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>" <?php echo $client_id == $client['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($client['name']); ?>
                    </option>
                 <?php endforeach; ?>
            </select>
        </div>

        <div class="grid-cards" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 0;">
            <div class="form-group">
                <label for="opening_date">Opening Date</label>
                <input type="date" id="opening_date" name="opening_date" value="<?php echo $opening_date; ?>">
            </div>

            <div class="form-group">
                <label for="closing_date">Closing Date *</label>
                <input type="date" id="closing_date" name="closing_date" value="<?php echo $closing_date; ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select name="status" id="status">
                <option value="Open" <?php echo $status == 'Open' ? 'selected' : ''; ?>>Open</option>
                <option value="Submitted" <?php echo $status == 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
                <option value="Won" <?php echo $status == 'Won' ? 'selected' : ''; ?>>Won</option>
                <option value="Lost" <?php echo $status == 'Lost' ? 'selected' : ''; ?>>Lost</option>
            </select>
        </div>

        <div class="form-group">
            <label>Upload Bid Documents (Multiple allowed)</label>
            
            <div id="drop-zone" onclick="document.getElementById('tender_docs').click()" 
                 style="border: 2px dashed #cbd5e1; border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; transition: all 0.2s; background: #f8fafc;">
                <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #94a3b8; margin-bottom: 1rem;"></i>
                <p style="margin: 0; color: #64748b; font-weight: 500;">Click to upload or drag and drop</p>
                <p style="margin: 0.5rem 0 0; color: #94a3b8; font-size: 0.875rem;">PDF, Word, or Image (Max 50MB per file)</p>
                <input type="file" name="tender_docs[]" id="tender_docs" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple 
                       style="display: none;" onchange="handleFileSelect(this)">
            </div>
            
            <small id="fileError" class="text-danger" style="display:none; margin-top: 0.5rem;"></small>

            <!-- Preview List for New Files -->
            <div id="new-file-list" style="margin-top: 1rem; display: none;">
                <h4 style="font-size: 0.9rem; color: #475569; margin-bottom: 0.5rem;">Selected Files:</h4>
                <ul id="preview-ul" style="list-style: none; padding: 0;"></ul>
            </div>

            <!-- Existing Documents -->
            <?php if (!empty($tender_docs)): ?>
                <div style="margin-top: 1.5rem;">
                    <h4 style="font-size: 0.9rem; color: #475569; margin-bottom: 0.5rem;">Previously Uploaded:</h4>
                    <ul style="list-style: none; padding-left: 0;">
                        <?php foreach ($tender_docs as $doc): ?>
                            <li style="display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1px solid #e2e8f0; padding: 0.75rem 1rem; margin-bottom: 0.5rem; border-radius: 6px;">
                                <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" style="color: #0f172a; text-decoration: none; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-file-alt" style="color: var(--primary-color);"></i> 
                                    <?php echo basename($doc['file_path']); ?>
                                </a>
                                <a href="tender_form.php?id=<?php echo $id; ?>&delete_doc=<?php echo $doc['id']; ?>" 
                                   onclick="return confirm('Delete this file?');" 
                                   class="text-danger" title="Delete File" style="opacity: 0.7; transition: opacity 0.2s;">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-right">
            <button type="submit" class="btn btn-primary">
                <?php echo $is_edit ? 'Update & Manage Items' : 'Create & Add Items'; ?>
            </button>
        </div>
    </form>
</div>

<script>
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('tender_docs');

    // Drag and Drop Events
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = 'var(--primary-color)';
        dropZone.style.background = '#f0fdf4'; // Light green
    });

    dropZone.addEventListener('dragleave', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = '#cbd5e1';
        dropZone.style.background = '#f8fafc';
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = '#cbd5e1';
        dropZone.style.background = '#f8fafc';
        
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            handleFileSelect(fileInput);
        }
    });

    function handleFileSelect(input) {
        validateFileSize(input);
        
        const previewList = document.getElementById('new-file-list');
        const ul = document.getElementById('preview-ul');
        ul.innerHTML = '';
        
        if (input.files.length > 0) {
            previewList.style.display = 'block';
            
            Array.from(input.files).forEach(file => {
                const li = document.createElement('li');
                li.style.cssText = 'display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1px solid #e2e8f0; padding: 0.5rem 1rem; margin-bottom: 0.5rem; border-radius: 6px; font-size: 0.9rem;';
                
                // Icon based on type
                let iconClass = 'fa-file';
                let iconColor = '#64748b';
                
                if (file.type.includes('pdf')) { iconClass = 'fa-file-pdf'; iconColor = '#ef4444'; }
                else if (file.type.includes('image')) { iconClass = 'fa-file-image'; iconColor = '#3b82f6'; }
                else if (file.type.includes('word')) { iconClass = 'fa-file-word'; iconColor = '#2563eb'; }
                
                li.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas ${iconClass}" style="color: ${iconColor};"></i>
                        <span style="color: #334155;">${file.name}</span>
                    </div>
                    <span style="color: #94a3b8; font-size: 0.8rem;">${(file.size / 1024 / 1024).toFixed(2)} MB</span>
                `;
                ul.appendChild(li);
            });
        } else {
            previewList.style.display = 'none';
        }
    }

    function validateFileSize(input) {
        const errorMsg = document.getElementById('fileError');
        const submitBtn = document.querySelector('button[type="submit"]');
        
        let totalSize = 0;
        let hasError = false;
        
        errorMsg.style.display = 'none';
        errorMsg.innerText = '';
        submitBtn.disabled = false;

        if (input.files.length > 0) {
            for (let i = 0; i < input.files.length; i++) {
                let fileSize = input.files[i].size; 
                let fileName = input.files[i].name;
                totalSize += fileSize;

                if (fileSize > 50 * 1024 * 1024) {
                    errorMsg.innerText = `File "${fileName}" exceeds 50MB limit.`;
                    hasError = true;
                }
            }

            if (totalSize > 1024 * 1024 * 1024) {
                errorMsg.innerText = `Total file size (${(totalSize / 1024 / 1024).toFixed(2)}MB) exceeds the 1GB limit.`;
                hasError = true;
            }
        }

        if (hasError) {
            errorMsg.style.display = 'block';
            submitBtn.disabled = true;
            input.value = ''; 
            document.getElementById('new-file-list').style.display = 'none';
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>