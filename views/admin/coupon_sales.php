<?php
// views/admin/coupon_sales.php
$pageTitle = 'Admin – Coupon Sales Tracker';
include BASE_PATH . 'views/partials/header.php';
?>

<style>
/* ── Coupon Sales Tracker Styles ───────────────────────────── */
.cs-hero {
    background: linear-gradient(135deg, var(--bi-hibiscus) 0%, var(--bi-sunglo) 100%);
    border-radius: 18px;
    padding: 2rem;
    margin-bottom: 1.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(166, 42, 96, 0.14);
}
.cs-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.20) 0%, transparent 70%);
    border-radius: 50%;
}
.cs-stat-card {
    background: rgba(255,255,255,0.96);
    border: 1px solid rgba(255,255,255,0.9);
    border-radius: 14px;
    padding: 1.25rem 1.5rem;
    color: var(--bi-dark);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    position: relative;
    z-index: 1;
    box-shadow: 0 4px 14px rgba(45, 10, 24, 0.08);
}
.cs-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(45, 10, 24, 0.12);
}
.cs-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    margin-bottom: 0.75rem;
}
.cs-stat-value {
    font-size: 1.75rem;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 0.25rem;
}
.cs-stat-label {
    font-size: 0.82rem;
    opacity: 0.7;
    font-weight: 500;
}
.cs-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    align-items: center;
    margin-bottom: 1.5rem;
}
.cs-search-box {
    position: relative;
    flex: 1;
    min-width: 220px;
    max-width: 400px;
}
.cs-search-box input {
    padding-left: 2.5rem;
    border-radius: 10px;
    border: 1.5px solid #dee2e6;
    height: 42px;
    font-size: 0.9rem;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.cs-search-box input:focus {
    border-color: #a62a60;
    box-shadow: 0 0 0 3px rgba(166,42,96,0.12);
}
.cs-search-box .search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #adb5bd;
    font-size: 1rem;
}
.cs-table-wrap {
    border-radius: 14px;
    overflow: hidden;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
}
.cs-table {
    margin-bottom: 0;
    font-size: 0.9rem;
}
.cs-table thead {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
}
.cs-table thead th {
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #495057;
    padding: 0.85rem 1rem;
    border-bottom: 2px solid #dee2e6;
    white-space: nowrap;
}
.cs-table tbody td {
    padding: 0.8rem 1rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f3f5;
}
.cs-table tbody tr {
    transition: background 0.15s;
}
.cs-table tbody tr:hover {
    background: #fdf2f7;
}
.cs-coupon-badge {
    display: inline-block;
    background: linear-gradient(135deg, #a62a60, #d4437b);
    color: #fff;
    font-weight: 700;
    font-size: 0.78rem;
    padding: 4px 10px;
    border-radius: 6px;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}
.cs-emp-code {
    font-family: 'Courier New', monospace;
    font-weight: 600;
    color: #0f3460;
    background: #e8f0fe;
    padding: 2px 8px;
    border-radius: 5px;
    font-size: 0.85rem;
}
.cs-amount {
    font-weight: 700;
    color: #198754;
    font-size: 0.95rem;
}
.cs-date-pill {
    background: #f0f4ff;
    color: #3d5a80;
    font-weight: 600;
    font-size: 0.82rem;
    padding: 3px 10px;
    border-radius: 20px;
    white-space: nowrap;
}
.cs-empty-state {
    text-align: center;
    padding: 4rem 2rem;
}
.cs-empty-state i {
    font-size: 3.5rem;
    color: #dee2e6;
    margin-bottom: 1rem;
    display: block;
}
.cs-btn-add {
    background: linear-gradient(135deg, #a62a60, #c94080);
    border: none;
    color: #fff;
    font-weight: 700;
    padding: 0.55rem 1.5rem;
    border-radius: 10px;
    font-size: 0.9rem;
    transition: transform 0.15s, box-shadow 0.15s;
}
.cs-btn-add:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(166,42,96,0.35);
    color: #fff;
}
.cs-btn-export {
    background: #198754;
    border: none;
    color: #fff;
    font-weight: 600;
    padding: 0.55rem 1.25rem;
    border-radius: 10px;
    font-size: 0.9rem;
    transition: transform 0.15s, box-shadow 0.15s;
}
.cs-btn-export:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(25,135,84,0.3);
    background: #157347;
    color: #fff;
}
/* Modal enhancements */
.cs-modal .modal-content {
    border: none;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
}
.cs-modal .modal-header {
    background: linear-gradient(135deg, var(--bi-hibiscus), var(--bi-sunglo));
    color: #fff;
    border-radius: 16px 16px 0 0;
    padding: 1.25rem 1.5rem;
}
.cs-modal .modal-header .btn-close {
    filter: brightness(0) invert(1);
}
.cs-modal .modal-body {
    padding: 1.75rem;
}
.cs-modal .form-label {
    font-weight: 600;
    font-size: 0.88rem;
    color: #344054;
    margin-bottom: 0.35rem;
}
.cs-modal .form-control,
.cs-modal .form-select {
    border-radius: 10px;
    border: 1.5px solid #dee2e6;
    padding: 0.55rem 0.85rem;
    font-size: 0.9rem;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.cs-modal .form-control:focus,
.cs-modal .form-select:focus {
    border-color: #a62a60;
    box-shadow: 0 0 0 3px rgba(166,42,96,0.12);
}
.cs-delete-form {
    display: inline;
}
/* Responsive tweaks */
@media (max-width: 768px) {
    .cs-hero { padding: 1.25rem; }
    .cs-stat-value { font-size: 1.35rem; }
    .cs-toolbar { flex-direction: column; align-items: stretch; }
    .cs-search-box { max-width: 100%; }
}
</style>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- ── Hero Stats ──────────────────────────────────────── -->
    <div class="cs-hero">
      <div class="row g-3">
        <div class="col-6 col-lg-3">
          <div class="cs-stat-card">
            <div class="cs-stat-icon" style="background:rgba(166,42,96,0.12);color:var(--bi-hibiscus)">
              <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div class="cs-stat-value"><?= (int)$stats['total_entries'] ?></div>
            <div class="cs-stat-label">Total Entries</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="cs-stat-card">
            <div class="cs-stat-icon" style="background:rgba(25,135,84,0.12);color:#198754">
              <i class="bi bi-currency-rupee"></i>
            </div>
            <div class="cs-stat-value">₹<?= number_format($stats['total_discount'], 0) ?></div>
            <div class="cs-stat-label">Total Discount Given</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="cs-stat-card">
            <div class="cs-stat-icon" style="background:rgba(13,110,253,0.12);color:#0d6efd">
              <i class="bi bi-people-fill"></i>
            </div>
            <div class="cs-stat-value"><?= (int)$stats['unique_salespersons'] ?></div>
            <div class="cs-stat-label">Sales Persons</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="cs-stat-card">
            <div class="cs-stat-icon" style="background:rgba(255,193,7,0.18);color:#997404">
              <i class="bi bi-shop-window"></i>
            </div>
            <div class="cs-stat-value"><?= (int)$stats['unique_parlours'] ?></div>
            <div class="cs-stat-label">Unique Parlours</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Toolbar ─────────────────────────────────────────── -->
    <div class="cs-toolbar">
      <div class="cs-search-box">
        <i class="bi bi-search search-icon"></i>
        <input type="text" id="csSearchInput" class="form-control" placeholder="Search entries…">
      </div>
      <div class="ms-auto d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-primary fw-600" data-bs-toggle="modal" data-bs-target="#csFieldManagerModal">
          <i class="bi bi-gear me-1"></i>Manage Fields
        </button>
        <a href="<?= APP_URL ?>index.php?page=admin_export_coupon_sales" class="btn cs-btn-export">
          <i class="bi bi-download me-1"></i>Export CSV
        </a>
        <button class="btn cs-btn-add" data-bs-toggle="modal" data-bs-target="#csEntryModal">
          <i class="bi bi-plus-circle me-1"></i>New Entry
        </button>
      </div>
    </div>

    <!-- ── Data Table ──────────────────────────────────────── -->
    <div class="cs-table-wrap">
      <div class="table-responsive">
        <table class="table cs-table align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Coupon Code</th>
              <th>Sales Person</th>
              <th>Emp. Code</th>
              <th>Date</th>
              <th>Due Date</th>
              <th>Parlour Name</th>
              <th>Discount (₹)</th>
              <th>Notes</th>
              <?php foreach ($customFields as $cf): ?>
                <th><?= h($cf['field_name']) ?></th>
              <?php endforeach; ?>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody id="csTableBody">
            <?php if (empty($entries)): ?>
            <tr id="csEmptyRow">
              <td colspan="9">
                <div class="cs-empty-state">
                  <i class="bi bi-receipt"></i>
                  <h5 class="text-muted fw-700">No entries yet</h5>
                  <p class="text-muted mb-0">Click <strong>"New Entry"</strong> to add your first coupon sales record.</p>
                </div>
              </td>
            </tr>
            <?php else: ?>
              <?php $n = 1; foreach ($entries as $entry): ?>
              <tr class="cs-row">
                <td class="text-muted fw-600"><?= $n++ ?></td>
                <td><span class="cs-coupon-badge"><?= h($entry['coupon_code']) ?></span></td>
                <td class="fw-600"><?= h($entry['salesperson_name']) ?></td>
                <td><span class="cs-emp-code"><?= h($entry['employee_code']) ?></span></td>
                <td><span class="cs-date-pill"><?= date('d M Y', strtotime($entry['entry_date'])) ?></span></td>
                <td>
                  <?php if (!empty($entry['due_date'])): ?>
                    <span class="cs-date-pill" style="background:#fff3cd;color:#856404;"><?= date('d M Y', strtotime($entry['due_date'])) ?></span>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>
                <td><?= h($entry['parlour_name']) ?></td>
                <td><span class="cs-amount">₹<?= number_format($entry['discount_amount'], 2) ?></span></td>
                <td>
                  <?php if (!empty($entry['notes'])): ?>
                    <span class="text-muted small" title="<?= h($entry['notes']) ?>">
                      <?= h(mb_strimwidth($entry['notes'], 0, 30, '…')) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>
                <?php 
                  $cData = json_decode($entry['custom_data'] ?? '{}', true) ?: [];
                  foreach ($customFields as $cf): 
                    $val = $cData[$cf['field_key']] ?? '';
                ?>
                  <td><?= h($val) !== '' ? h($val) : '<span class="text-muted small">—</span>' ?></td>
                <?php endforeach; ?>
                <td class="text-center">
                  <div class="d-flex justify-content-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-primary btn-cs-edit" title="Edit"
                            data-entry="<?= h(json_encode($entry, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                      <i class="bi bi-pencil"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ── Add / Edit Modal ──────────────────────────────────────── -->
<div class="modal fade cs-modal" id="csEntryModal" tabindex="-1" aria-labelledby="csEntryModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-800" id="csEntryModalLabel">
          <i class="bi bi-receipt-cutoff me-2"></i>Add Coupon Sale Entry
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form action="<?= APP_URL ?>index.php?page=admin_save_coupon_sale" method="POST" id="csEntryForm">
          <?= csrfField() ?>
          <input type="hidden" name="id" id="cs_id" value="0">

          <div class="row g-3">
            <!-- Coupon Code -->
            <div class="col-md-6">
              <label class="form-label">Coupon Code <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text" style="border-radius:10px 0 0 10px"><i class="bi bi-ticket-detailed"></i></span>
                <input type="text" name="coupon_code" id="cs_coupon_code"
                       class="form-control text-uppercase" placeholder="e.g. SUMMER50" required
                       style="border-radius:0 10px 10px 0">
              </div>
            </div>

            <!-- Date -->
            <div class="col-md-6">
              <label class="form-label">Date <span class="text-danger">*</span></label>
              <input type="date" name="entry_date" id="cs_entry_date"
                     class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <!-- Due Date -->
            <div class="col-md-6">
              <label class="form-label">Due Date <span class="text-muted fw-normal">(optional)</span></label>
              <input type="date" name="due_date" id="cs_due_date"
                     class="form-control">
            </div>

            <!-- Sales Person Name -->
            <div class="col-md-6">
              <label class="form-label">Sales Person Name <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text" style="border-radius:10px 0 0 10px"><i class="bi bi-person-fill"></i></span>
                <input type="text" name="salesperson_name" id="cs_salesperson_name"
                       class="form-control" placeholder="Full name" required
                       style="border-radius:0 10px 10px 0">
              </div>
            </div>

            <!-- Employee Code -->
            <div class="col-md-6">
              <label class="form-label">Employee Code <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text" style="border-radius:10px 0 0 10px"><i class="bi bi-hash"></i></span>
                <input type="text" name="employee_code" id="cs_employee_code"
                       class="form-control" placeholder="e.g. EMP001" required
                       style="border-radius:0 10px 10px 0">
              </div>
            </div>

            <!-- Parlour Name -->
            <div class="col-md-6">
              <label class="form-label">Parlour Name <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text" style="border-radius:10px 0 0 10px"><i class="bi bi-shop"></i></span>
                <input type="text" name="parlour_name" id="cs_parlour_name"
                       class="form-control" placeholder="Beauty parlour name" required
                       style="border-radius:0 10px 10px 0">
              </div>
            </div>

            <!-- Discount Amount -->
            <div class="col-md-6">
              <label class="form-label">Discount Amount (₹) <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text" style="border-radius:10px 0 0 10px"><i class="bi bi-currency-rupee"></i></span>
                <input type="number" name="discount_amount" id="cs_discount_amount"
                       class="form-control" placeholder="0.00" step="0.01" min="0.01" required
                       style="border-radius:0 10px 10px 0">
              </div>
            </div>

            <!-- Notes -->
            <div class="col-12">
              <label class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
              <textarea name="notes" id="cs_notes" class="form-control" rows="2"
                        placeholder="Any additional remarks…"></textarea>
            </div>

            <!-- Dynamic Custom Fields -->
            <?php foreach ($customFields as $cf): ?>
              <div class="col-md-6">
                <label class="form-label">
                  <?= h($cf['field_name']) ?> 
                  <?php if ($cf['is_required']): ?><span class="text-danger">*</span><?php endif; ?>
                </label>
                <?php if ($cf['field_type'] === 'textarea'): ?>
                  <textarea name="custom_fields[<?= $cf['field_key'] ?>]" id="cs_cf_<?= $cf['field_key'] ?>"
                            class="form-control" rows="2" <?= $cf['is_required'] ? 'required' : '' ?>></textarea>
                <?php elseif ($cf['field_type'] === 'date'): ?>
                  <input type="date" name="custom_fields[<?= $cf['field_key'] ?>]" id="cs_cf_<?= $cf['field_key'] ?>"
                         class="form-control" <?= $cf['is_required'] ? 'required' : '' ?>>
                <?php elseif ($cf['field_type'] === 'number'): ?>
                  <input type="number" name="custom_fields[<?= $cf['field_key'] ?>]" id="cs_cf_<?= $cf['field_key'] ?>"
                         class="form-control" step="any" <?= $cf['is_required'] ? 'required' : '' ?>>
                <?php else: ?>
                  <input type="text" name="custom_fields[<?= $cf['field_key'] ?>]" id="cs_cf_<?= $cf['field_key'] ?>"
                         class="form-control" <?= $cf['is_required'] ? 'required' : '' ?>>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                    style="border-radius:10px">Cancel</button>
            <button type="submit" class="btn cs-btn-add px-5">
              <i class="bi bi-check2-circle me-1"></i>Save Entry
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ── Field Manager Modal ────────────────────────────────────── -->
<div class="modal fade cs-modal" id="csFieldManagerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-800">
          <i class="bi bi-gear me-2"></i>Manage Custom Fields
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        
        <h6 class="fw-700 mb-3">Existing Fields</h6>
        <div class="table-responsive mb-4">
          <table class="table table-bordered table-sm align-middle">
            <thead class="table-light">
              <tr>
                <th>Field Name</th>
                <th>Type</th>
                <th>Required</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($customFields)): ?>
                <tr>
                  <td colspan="4" class="text-center text-muted py-3">No custom fields defined.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($customFields as $cf): ?>
                  <tr>
                    <td class="fw-600"><?= h($cf['field_name']) ?></td>
                    <td><span class="badge bg-secondary"><?= h($cf['field_type']) ?></span></td>
                    <td><?= $cf['is_required'] ? '<span class="badge bg-danger">Yes</span>' : 'No' ?></td>
                    <td class="text-center">
                      <form action="<?= APP_URL ?>index.php?page=admin_delete_coupon_field" method="POST" class="d-inline cs-pwd-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="field_id" value="<?= (int)$cf['field_id'] ?>">
                        <input type="hidden" name="admin_password" value="">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i> Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <hr>

        <h6 class="fw-700 mt-4 mb-3">Add New Field</h6>
        <form action="<?= APP_URL ?>index.php?page=admin_add_coupon_field" method="POST" class="cs-pwd-form">
          <?= csrfField() ?>
          <input type="hidden" name="admin_password" value="">
          
          <div class="row g-3 align-items-end">
            <div class="col-md-4">
              <label class="form-label">Field Label Name <span class="text-danger">*</span></label>
              <input type="text" name="field_name" class="form-control" required placeholder="e.g. Customer Phone">
            </div>
            <div class="col-md-4">
              <label class="form-label">Field Type</label>
              <select name="field_type" class="form-select">
                <option value="text">Text (Short)</option>
                <option value="number">Number</option>
                <option value="date">Date</option>
                <option value="textarea">Textarea (Long)</option>
              </select>
            </div>
            <div class="col-md-2 text-center pb-2">
              <div class="form-check form-switch d-inline-block">
                <input class="form-check-input" type="checkbox" name="is_required" id="reqSwitch" value="1">
                <label class="form-check-label" for="reqSwitch">Required?</label>
              </div>
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-primary w-100 fw-600" style="border-radius:10px;">
                <i class="bi bi-plus-lg"></i> Add
              </button>
            </div>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<!-- ── Masked Admin Password Confirm Modal ──────────────────── -->
<div class="modal fade cs-modal" id="csPwdConfirmModal" tabindex="-1" aria-labelledby="csPwdConfirmLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-700" id="csPwdConfirmLabel"><i class="bi bi-shield-lock me-2"></i>Confirm Password</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <label class="form-label" for="csPwdInput">Enter Admin Password</label>
        <input type="password" id="csPwdInput" class="form-control mb-3" autocomplete="current-password" required>
        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-sm btn-primary fw-600" id="csPwdConfirmBtn">Confirm</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// ── Masked Admin Password Prompt Handler ─────────────────────
(function () {
    let pendingForm = null;
    const modalEl   = document.getElementById('csPwdConfirmModal');
    const pwdInput  = document.getElementById('csPwdInput');
    const confirmBtn = document.getElementById('csPwdConfirmBtn');

    document.querySelectorAll('form.cs-pwd-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.pwdConfirmed === '1') {
                return true;
            }
            e.preventDefault();
            pendingForm = form;
            pwdInput.value = '';
            new bootstrap.Modal(modalEl).show();
            setTimeout(function () { pwdInput.focus(); }, 250);
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (!pendingForm || !pwdInput.value) {
            pwdInput.focus();
            return;
        }
        pendingForm.querySelector('input[name="admin_password"]').value = pwdInput.value;
        pendingForm.dataset.pwdConfirmed = '1';
        pendingForm.submit();
    });
})();

// ── Edit: pre-fill modal ─────────────────────────────────────
function csEdit(entry) {
    document.getElementById('cs_id').value              = entry.entry_id;
    document.getElementById('cs_coupon_code').value      = entry.coupon_code;
    document.getElementById('cs_salesperson_name').value = entry.salesperson_name;
    document.getElementById('cs_employee_code').value    = entry.employee_code;
    document.getElementById('cs_entry_date').value       = entry.entry_date;
    document.getElementById('cs_due_date').value         = entry.due_date || '';
    document.getElementById('cs_parlour_name').value     = entry.parlour_name;
    document.getElementById('cs_discount_amount').value  = parseFloat(entry.discount_amount).toFixed(2);
    document.getElementById('cs_notes').value            = entry.notes || '';

    // Populate custom fields if they exist
    let cData = {};
    try {
        cData = JSON.parse(entry.custom_data) || {};
    } catch(e) {}
    
    <?php foreach ($customFields as $cf): ?>
      const el_<?= $cf['field_key'] ?> = document.getElementById('cs_cf_<?= $cf['field_key'] ?>');
      if (el_<?= $cf['field_key'] ?>) {
          el_<?= $cf['field_key'] ?>.value = cData['<?= $cf['field_key'] ?>'] || '';
      }
    <?php endforeach; ?>

    document.getElementById('csEntryModalLabel').innerHTML =
        '<i class="bi bi-pencil-square me-2"></i>Edit Entry #' + parseInt(entry.entry_id, 10);

    var modal = new bootstrap.Modal(document.getElementById('csEntryModal'));
    modal.show();
}

// ── Bind edit buttons safely via data-entry attribute ────────
document.querySelectorAll('.btn-cs-edit').forEach(function (btn) {
    btn.addEventListener('click', function () {
        csEdit(JSON.parse(this.dataset.entry));
    });
});

// ── Reset modal on close ─────────────────────────────────────
document.getElementById('csEntryModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('csEntryForm').reset();
    document.getElementById('cs_id').value = '0';
    document.getElementById('cs_entry_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('cs_due_date').value = '';
    document.getElementById('csEntryModalLabel').innerHTML =
        '<i class="bi bi-receipt-cutoff me-2"></i>Add Coupon Sale Entry';
});

// ── Live search / filter ─────────────────────────────────────
document.getElementById('csSearchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#csTableBody tr.cs-row');
    let visible = 0;

    rows.forEach(function (row) {
        const text = row.textContent.toLowerCase();
        if (text.includes(q)) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });

    // Show/hide empty state
    const emptyRow = document.getElementById('csEmptyRow');
    if (emptyRow) {
        emptyRow.style.display = (visible === 0 && rows.length > 0) ? '' : 'none';
    }
});
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
