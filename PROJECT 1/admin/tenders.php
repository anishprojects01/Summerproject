<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM tenders WHERE id = ?");
        $stmt->execute([$id]);

        echo "<script>window.location.href='tenders.php?msg=deleted';</script>";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Tenders
try {
    $stmt = $pdo->query("
        SELECT t.*, c.name as client_name, 
        (SELECT COUNT(*) FROM tender_documents td WHERE td.tender_id = t.id) as doc_count
        FROM tenders t 
        JOIN clients c ON t.client_id = c.id 
        ORDER BY t.created_at DESC
    ");
    $tenders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching tenders: " . $e->getMessage());
}
?>

<div class="page-header">
    <h2>Tender Management</h2>
    <a href="tender_form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create New Tender</a>
</div>

<?php if (isset($error)): ?>
    <div class="alert-error">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tender Title</th>
                    <th>Client</th>
                    <th>Dates</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tenders) > 0): ?>
                    <?php foreach ($tenders as $index => $tender): ?>
                        <tr>
                            <td>
                                <?php echo $index + 1; ?>
                            </td>
                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($tender['title']); ?>
                                </strong>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($tender['client_name']); ?>
                            </td>
                            <td>
                                <small>
                                    Open:
                                    <?php echo $tender['opening_date']; ?><br>
                                    Close:
                                    <?php echo $tender['closing_date']; ?>
                                </small>
                            </td>
                            <td>
                                <?php
                                $statusClass = '';
                                switch ($tender['status']) {
                                    case 'Won':
                                        $statusClass = 'badge-success';
                                        break;
                                    case 'Lost':
                                        $statusClass = 'badge-danger';
                                        break;
                                    case 'Submitted':
                                        $statusClass = 'badge-warning';
                                        break;
                                    default:
                                        $statusClass = 'badge-info';
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $tender['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <!-- Upload Document -->
                                    <a href="tender_form.php?id=<?php echo $tender['id']; ?>" class="btn-icon"
                                       style="background-color: #f1f5f9; color: #64748b;" title="Upload Document">
                                        <i class="fas fa-upload"></i>
                                    </a>

                                    <!-- View Documents (Folder) -->
                                    <?php if ($tender['doc_count'] > 0): ?>
                                        <button onclick="openDocModal(<?php echo $tender['id']; ?>)" class="btn-icon"
                                            title="View/Delete <?php echo $tender['doc_count']; ?> Documents"
                                            style="background-color: #fef3c7; color: #d97706; min-width: auto; padding: 0 8px; width: auto; gap: 5px;">
                                            <i class="fas fa-folder-open"></i> 
                                            <span style="font-weight: 600; font-size: 0.8rem;"><?php echo $tender['doc_count']; ?></span>
                                        </button>
                                    <?php endif; ?>

                                    <!-- Costing (List) -->
                                    <a href="tender_details.php?id=<?php echo $tender['id']; ?>" class="btn-icon"
                                       style="background-color: #e0f2fe; color: #0284c7;" title="Items & Costing">
                                        <i class="fas fa-list"></i>
                                    </a>

                                    <!-- Edit -->
                                    <a href="tender_form.php?id=<?php echo $tender['id']; ?>" class="btn-icon"
                                       style="background-color: #dcfce7; color: #16a34a;" title="Edit Tender">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <!-- Delete -->
                                    <a href="tenders.php?delete=<?php echo $tender['id']; ?>" class="btn-icon"
                                       style="background-color: #fee2e2; color: #dc2626;" title="Delete Tender"
                                       onclick="return confirm('Are you sure you want to delete this tender?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No tenders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>



<!-- Document Viewer Modal -->
<div id="docModal" class="modal"
    style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
    <div class="modal-content"
        style="background-color:#fff; margin:5% auto; padding:0; border:none; width:50%; max-width: 600px; border-radius:12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden;">

        <div
            style="background: #f8fafc; padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin:0; color: #0f172a; font-size: 1.1rem; font-weight: 600;">Tender Documents</h3>
            <span class="close" onclick="closeDocModal()"
                style="color:#64748b; font-size:1.5rem; line-height: 1; cursor:pointer transition: color 0.2s;">&times;</span>
        </div>

        <div id="docList" style="padding: 1.5rem;">
            <!-- Documents will be loaded here -->
            <p class="text-center" style="color: #64748b;">Loading...</p>
        </div>

        <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: right;">
            <button onclick="closeDocModal()" class="btn btn-secondary"
                style="background: #e2e8f0; color: #475569; border: none; padding: 0.5rem 1rem; border-radius: 6px; cursor: pointer;">Close</button>
        </div>
    </div>
</div>

<script>
    function openDocModal(tenderId) {
        const modal = document.getElementById('docModal');
        const list = document.getElementById('docList');
        modal.style.display = 'block';
        list.innerHTML = '<p class="text-center">Loading...</p>';

        fetch(`api/get_tender_docs.php?tender_id=${tenderId}`)
            .then(res => res.json())
            .then(docs => {
                if (docs.length === 0) {
                    list.innerHTML = '<p class="text-center text-muted">No documents found.</p>';
                    return;
                }

                let html = '<ul style="list-style:none; padding:0;">';
                docs.forEach(doc => {
                    const fileName = doc.file_path.split('/').pop();

                    // Determine Icon
                    let iconClass = 'fa-file';
                    let iconColor = '#64748b';
                    if (fileName.includes('.pdf')) { iconClass = 'fa-file-pdf'; iconColor = '#ef4444'; }
                    else if (fileName.match(/\.(jpg|jpeg|png)$/i)) { iconClass = 'fa-file-image'; iconColor = '#3b82f6'; }
                    else if (fileName.match(/\.(doc|docx)$/i)) { iconClass = 'fa-file-word'; iconColor = '#2563eb'; }

                    html += `
                    <li style="display:flex; justify-content:space-between; align-items:center; padding: 0.75rem 1rem; border-bottom:1px solid #f1f5f9; transition: background 0.2s;">
                        <a href="../${doc.file_path}" target="_blank" style="color:#334155; text-decoration:none; display:flex; align-items:center; gap: 0.75rem; font-weight: 500;">
                            <div style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; border-radius: 6px;">
                                <i class="fas ${iconClass}" style="color:${iconColor}; font-size: 1.1rem;"></i>
                            </div>
                            ${fileName}
                        </a>
                        <button onclick="deleteDoc(${doc.id}, ${tenderId})" class="btn btn-sm btn-danger" 
                            style="padding: 0.4rem 0.6rem; border-radius: 6px; background: #fee2e2; color: #ef4444; border: none; cursor: pointer; transition: background 0.2s;"
                            title="Delete this file">
                            <i class="fas fa-trash"></i>
                        </button>
                    </li>
                `;
                });
                html += '</ul>';
                list.innerHTML = html;
            })
            .catch(err => {
                console.error(err);
                list.innerHTML = '<p class="text-danger">Error loading documents.</p>';
            });
    }

    function closeDocModal() {
        document.getElementById('docModal').style.display = 'none';
    }

    function deleteDoc(docId, tenderId) {
        if (!confirm('Are you sure you want to delete this document?')) return;

        fetch('api/delete_tender_doc.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: docId
            })
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Reload the list
                    openDocModal(tenderId);
                    // Optionally refresh the main page count (simplified: just reload page or ignore)
                    // window.location.reload(); 
                } else {
                    alert('Error deleting document: ' + data.message);
                }
            })
            .catch(err => alert('Error connecting to server'));
    }

    // Close on click outside
    window.onclick = function (event) {
        const modal = document.getElementById('docModal');
        if (event.target == modal) {
            closeDocModal();
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>