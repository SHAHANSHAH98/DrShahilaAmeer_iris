<?php
require 'config.php';
check_login();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'];

    if ($action == 'save') {
        $clinic_name = trim($_POST['clinic_name']);
        $address = trim($_POST['address']);
        $city = trim($_POST['city']);
        $state = trim($_POST['state']);
        $postal_code = trim($_POST['postal_code']);
        $latitude = $_POST['latitude'] ? (float)$_POST['latitude'] : null;
        $longitude = $_POST['longitude'] ? (float)$_POST['longitude'] : null;
        $phone = trim($_POST['phone']);
        $whatsapp = trim($_POST['whatsapp_number']);
        $email = trim($_POST['email']);
        $working_hours = trim($_POST['working_hours']);
        $emergency = trim($_POST['emergency_contact']);
        $map_embed = trim($_POST['map_embed_code']);
        $status = $_POST['status'] ?? 'active';

        if ($id) {
            $stmt = $pdo->prepare("UPDATE locations SET clinic_name=?, address=?, city=?, state=?, postal_code=?, latitude=?, longitude=?, phone=?, whatsapp_number=?, email=?, working_hours=?, emergency_contact=?, map_embed_code=?, status=? WHERE id=?");
            $stmt->execute([$clinic_name, $address, $city, $state, $postal_code, $latitude, $longitude, $phone, $whatsapp, $email, $working_hours, $emergency, $map_embed, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO locations (clinic_name, address, city, state, postal_code, latitude, longitude, phone, whatsapp_number, email, working_hours, emergency_contact, map_embed_code, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$clinic_name, $address, $city, $state, $postal_code, $latitude, $longitude, $phone, $whatsapp, $email, $working_hours, $emergency, $map_embed, $status]);
        }
        header("Location: locations.php?msg=Location+Saved");
        exit;
    }

    if ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM locations WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: locations.php?msg=Location+Deleted");
        exit;
    }
}

$locations = $pdo->query("SELECT * FROM locations ORDER BY id DESC")->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Clinic Locations</h2>
        <p class="text-muted">Manage your physical clinic presence and GEO data.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#locationModal" onclick="clearLocationForm()">
        <i class="fas fa-plus me-2"></i> Add Clinic Location
    </button>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">
    <?php foreach ($locations as $loc): ?>
    <div class="col-md-6 mb-4">
        <div class="table-card p-4">
            <div class="d-flex justify-content-between">
                <h5 class="fw-bold text-primary mb-1"><?= htmlspecialchars($loc['clinic_name']) ?></h5>
                <span class="badge <?= $loc['status'] == 'active' ? 'bg-success' : 'bg-secondary' ?> h-100"><?= ucfirst($loc['status']) ?></span>
            </div>
            <p class="small text-muted mb-3"><i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($loc['address']) ?>, <?= htmlspecialchars($loc['city']) ?></p>
            
            <div class="row g-2 mb-3">
                <div class="col-6"><small><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($loc['phone']) ?></small></div>
                <div class="col-6"><small><i class="fab fa-whatsapp me-1 text-success"></i> <?= htmlspecialchars($loc['whatsapp_number']) ?></small></div>
            </div>

            <div class="btn-group w-100 gap-2">
                <button class="btn btn-light border btn-sm" onclick='editLocation(<?= json_encode($loc) ?>)'>
                    <i class="fas fa-edit me-1"></i> Edit
                </button>
                <form method="POST" class="d-inline" style="flex:1" onsubmit="return confirm('Delete this location?')">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $loc['id'] ?>">
                    <button type="submit" class="btn btn-light border btn-sm text-danger w-100">
                        <i class="fas fa-trash me-1"></i> Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Location Modal -->
<div class="modal fade" id="locationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content border-0 shadow-lg">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="loc_id">
            
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Clinic Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Clinic Name</label>
                        <input type="text" name="clinic_name" id="loc_name" class="form-control" required placeholder="e.g., Dr. Shahila's City Clinic">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">City</label>
                        <input type="text" name="city" id="loc_city" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Full Address</label>
                        <textarea name="address" id="loc_address" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">State</label>
                        <input type="text" name="state" id="loc_state" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Postal Code</label>
                        <input type="text" name="postal_code" id="loc_zip" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" id="loc_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Latitude</label>
                        <input type="text" name="latitude" id="loc_lat" class="form-control" placeholder="17.3850">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Longitude</label>
                        <input type="text" name="longitude" id="loc_lng" class="form-control" placeholder="78.4867">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone</label>
                        <input type="text" name="phone" id="loc_phone" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">WhatsApp Number</label>
                        <input type="text" name="whatsapp_number" id="loc_wa" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Working Hours</label>
                        <input type="text" name="working_hours" id="loc_hours" class="form-control" placeholder="Mon-Sat: 10:00 AM - 08:00 PM">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Google Map Embed Code</label>
                        <textarea name="map_embed_code" id="loc_map" class="form-control" rows="3" placeholder='<iframe src="..."></iframe>'></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 fw-bold">Save Location</button>
            </div>
        </form>
    </div>
</div>

<script>
function clearLocationForm() {
    document.getElementById('loc_id').value = '';
    document.getElementById('loc_name').value = '';
    document.getElementById('loc_city').value = '';
    document.getElementById('loc_address').value = '';
    document.getElementById('loc_state').value = '';
    document.getElementById('loc_zip').value = '';
    document.getElementById('loc_lat').value = '';
    document.getElementById('loc_lng').value = '';
    document.getElementById('loc_phone').value = '';
    document.getElementById('loc_wa').value = '';
    document.getElementById('loc_hours').value = '';
    document.getElementById('loc_map').value = '';
    document.getElementById('loc_status').value = 'active';
}

function editLocation(loc) {
    document.getElementById('loc_id').value = loc.id;
    document.getElementById('loc_name').value = loc.clinic_name;
    document.getElementById('loc_city').value = loc.city;
    document.getElementById('loc_address').value = loc.address;
    document.getElementById('loc_state').value = loc.state;
    document.getElementById('loc_zip').value = loc.postal_code;
    document.getElementById('loc_lat').value = loc.latitude;
    document.getElementById('loc_lng').value = loc.longitude;
    document.getElementById('loc_phone').value = loc.phone;
    document.getElementById('loc_wa').value = loc.whatsapp_number;
    document.getElementById('loc_hours').value = loc.working_hours;
    document.getElementById('loc_map').value = loc.map_embed_code;
    document.getElementById('loc_status').value = loc.status;
    new bootstrap.Modal(document.getElementById('locationModal')).show();
}
</script>

<?php require 'footer.php'; ?>
