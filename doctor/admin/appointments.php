<?php
require 'config.php';
check_login();

$stmt = $pdo->query("SELECT * FROM appointments ORDER BY created_at DESC");
$appointments = $stmt->fetchAll();

require 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div style="flex: 1; min-width: 250px;">
        <h2 style="font-weight: 800; color: #2d3748; margin: 0; font-size: calc(1.3rem + 0.6vw);">Appointment Management
        </h2>
        <p class="text-muted mb-0">Review and manage patient booking requests.</p>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success shadow-sm alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Patient Details</th>
                    <th>Booking Date</th>
                    <th>AI Triage</th>
                    <th>Status</th>
                    <th>Submitted On</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $row): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div
                                    style="width: 45px; height: 45px; background: rgba(16, 128, 162, 0.1); color: #1080a2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; font-weight: 700;">
                                    <?= strtoupper(substr($row['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 700; color: #2d3748; word-break: break-all;">
                                        <?= htmlspecialchars($row['name']) ?>
                                    </div>
                                    <div style="font-size: 13px; color: #718096; overflow-wrap: anywhere;">
                                        <i class="fas fa-phone-alt me-1" style="font-size: 11px;"></i>
                                        <span class="text-nowrap"><?= htmlspecialchars($row['phone']) ?></span>
                                        <span class="d-none d-sm-inline mx-1">|</span>
                                        <br class="d-sm-none">
                                        <i class="fas fa-envelope me-1" style="font-size: 11px;"></i>
                                        <span
                                            style="word-break: break-all;"><?= htmlspecialchars($row['email'] ?? 'N/A') ?></span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #4a5568;">
                                <i class="far fa-calendar-check me-2 text-primary"></i>
                                <?= date('M d, Y', strtotime($row['appointment_date'])) ?>
                            </div>
                        </td>
                        <td>
                            <?php
                            $priority = $row['priority_level'] ?? 'low';
                            $p_class = $priority == 'urgent' ? 'bg-danger' : ($priority == 'high' ? 'bg-warning text-dark' : ($priority == 'medium' ? 'bg-info text-white' : 'bg-success'));
                            ?>
                            <div class="badge <?= $p_class ?> mb-1" style="font-size: 10px;"><?= strtoupper($priority) ?>
                            </div>
                            <div class="progress shadow-none mt-1" style="height: 4px; border-radius: 10px; width: 60px;">
                                <div class="progress-bar <?= $p_class ?>" role="progressbar"
                                    style="width: <?= min(100, ($row['risk_score'] ?? 0) * 10) ?>%;"></div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $status = $row['status'] ?? 'pending';
                            $s_bg = $status == 'pending' ? 'rgba(237, 137, 54, 0.1)' : ($status == 'completed' ? 'rgba(72, 187, 120, 0.1)' : 'rgba(229, 62, 62, 0.1)');
                            $s_color = $status == 'pending' ? '#ed8936' : ($status == 'completed' ? '#48bb78' : '#e53e3e');
                            ?>
                            <span class="status-badge"
                                style="background: <?= $s_bg ?>; color: <?= $s_color ?>; padding: 5px 12px; border-radius: 50px; font-size: 12px; font-weight: 600;">
                                <i class="fas fa-circle me-1" style="font-size: 8px; vertical-align: middle;"></i>
                                <?= ucfirst($status) ?>
                            </span>
                        </td>
                        <td>
                            <span class="text-muted"
                                style="font-size: 13px;"><?= date('M d, H:i', strtotime($row['created_at'])) ?></span>
                        </td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-action btn-view shadow-none" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false" data-bs-boundary="viewport">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0"
                                    style="border-radius: 12px; font-size: 14px; padding: 10px; min-width: 180px;">
                                    <li class="dropdown-header"
                                        style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #cbd5e0;">
                                        Actions</li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)"
                                            onclick='showDetails(<?= json_encode($row) ?>)'><i
                                                class="fas fa-eye me-2 text-primary"></i> View Details</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li class="dropdown-header"
                                        style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #cbd5e0;">
                                        Update Status</li>
                                    <li><a class="dropdown-item py-2"
                                            href="appointment_status.php?id=<?= $row['id'] ?>&status=pending"><i
                                                class="fas fa-clock me-2 text-warning"></i> Mark Pending</a></li>
                                    <li><a class="dropdown-item py-2"
                                            href="appointment_status.php?id=<?= $row['id'] ?>&status=completed"><i
                                                class="fas fa-check-circle me-2 text-success"></i> Mark Completed</a></li>
                                    <li><a class="dropdown-item py-2"
                                            href="appointment_status.php?id=<?= $row['id'] ?>&status=cancelled"><i
                                                class="fas fa-times-circle me-2 text-danger"></i> Mark Cancelled</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item py-2 text-danger"
                                            href="appointment_delete.php?id=<?= $row['id'] ?>"
                                            onclick="return confirm('Delete this record?')"><i
                                                class="fas fa-trash-alt me-2"></i> Delete Permanently</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($appointments) == 0): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="mb-3" style="font-size: 40px; color: #e2e8f0;"><i class="fas fa-calendar-times"></i>
                            </div>
                            <h5 style="color: #4a5568;">No appointment requests</h5>
                            <p class="text-muted">New requests from the website will appear here.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalPatientName">Patient Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2 d-block">Message / Reasons</label>
                    <div id="modalMessage" class="p-3 bg-light rounded-3 italic"></div>
                </div>
                <div class="mb-4" id="symptomsSection">
                    <label class="text-muted small fw-bold text-uppercase mb-2 d-block">Reported Symptoms</label>
                    <div id="modalSymptoms" class="p-3 bg-light rounded-3 text-danger fw-bold"></div>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted small fw-bold text-uppercase mb-1 d-block">AI Flag</label>
                        <div id="modalAIFlag"></div>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small fw-bold text-uppercase mb-1 d-block">Risk Score</label>
                        <div id="modalRiskScore" class="h5 fw-bold mb-0"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    function showDetails(data) {
        document.getElementById('modalPatientName').innerText = data.name;
        document.getElementById('modalMessage').innerText = data.message || 'No message provided.';

        if (data.symptoms) {
            document.getElementById('symptomsSection').style.display = 'block';
            document.getElementById('modalSymptoms').innerText = data.symptoms;
        } else {
            document.getElementById('symptomsSection').style.display = 'none';
        }

        document.getElementById('modalRiskScore').innerText = (data.risk_score || 0) + ' / 10';
        document.getElementById('modalAIFlag').innerHTML = data.ai_flag == 1
            ? '<span class="badge bg-danger">DETECTED</span>'
            : '<span class="badge bg-secondary">NORMAL</span>';

        new bootstrap.Modal(document.getElementById('detailsModal')).show();
    }
</script>

<?php require 'footer.php'; ?>