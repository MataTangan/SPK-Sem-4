<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';

$pageTitle = 'Data Kriteria';
$activePage = 'kriteria';
$editCriteria = null;

if ($pdo) {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'save' || $action === 'update') {
                [$payload, $errors] = validateCriteriaPayload($_POST);

                if ($errors) {
                    setFlash('danger', implode(' ', $errors));
                } elseif ($action === 'save') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO criteria (code, name, field_key, attribute, weight, sort_order, is_active)
                         VALUES (:code, :name, :field_key, :attribute, :weight, :sort_order, :is_active)'
                    );
                    $stmt->execute($payload);
                    setFlash('success', 'Kriteria berhasil ditambahkan.');
                    redirect('data_kriteria.php');
                } else {
                    $payload['id'] = (int) ($_POST['id'] ?? 0);
                    $stmt = $pdo->prepare(
                        'UPDATE criteria
                         SET code = :code, name = :name, field_key = :field_key, attribute = :attribute,
                             weight = :weight, sort_order = :sort_order, is_active = :is_active
                         WHERE id = :id'
                    );
                    $stmt->execute($payload);
                    setFlash('success', 'Kriteria berhasil diperbarui.');
                    redirect('data_kriteria.php');
                }
            }

            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM criteria WHERE id = :id');
                $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Kriteria berhasil dihapus.');
                redirect('data_kriteria.php');
            }
        }

        if (isset($_GET['edit'])) {
            $stmt = $pdo->prepare('SELECT * FROM criteria WHERE id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            $editCriteria = $stmt->fetch() ?: null;
        }
    } catch (Throwable $exception) {
        setFlash('danger', $exception->getMessage());
    }
}

$criteriaRows = $pdo ? getCriteria($pdo, false) : [];
$preparedRows = $criteriaRows ? DecisionMethods::prepareCriteria($criteriaRows) : [];
$fields = criteriaFields();
$attributes = attributeOptions();
require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="panel form-panel">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1"><?= $editCriteria ? 'Edit kriteria' : 'Tambah kriteria'; ?></p>
                        <h2 class="section-title">Form Kriteria</h2>
                    </div>
                </div>
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?= $editCriteria ? 'update' : 'save'; ?>">
                    <?php if ($editCriteria): ?>
                        <input type="hidden" name="id" value="<?= (int) $editCriteria['id']; ?>">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-5">
                            <label class="form-label">Kode</label>
                            <input type="text" class="form-control" name="code" required value="<?= e($editCriteria['code'] ?? ''); ?>" placeholder="C1">
                        </div>
                        <div class="col-7">
                            <label class="form-label">Urutan</label>
                            <input type="number" class="form-control" name="sort_order" required value="<?= e($editCriteria['sort_order'] ?? '1'); ?>">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Nama Kriteria</label>
                        <input type="text" class="form-control" name="name" required value="<?= e($editCriteria['name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Field Laptop</label>
                        <select class="form-select" name="field_key" required>
                            <?php foreach ($fields as $key => $label): ?>
                                <option value="<?= e($key); ?>" <?= (($editCriteria['field_key'] ?? '') === $key) ? 'selected' : ''; ?>><?= e($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Atribut</label>
                            <select class="form-select" name="attribute" required>
                                <?php foreach ($attributes as $key => $label): ?>
                                    <option value="<?= e($key); ?>" <?= (($editCriteria['attribute'] ?? '') === $key) ? 'selected' : ''; ?>><?= e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Bobot</label>
                            <input type="number" min="0" step="0.0001" class="form-control" name="weight" required value="<?= e($editCriteria['weight'] ?? '0.10'); ?>">
                        </div>
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= ((int) ($editCriteria['is_active'] ?? 1) === 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="isActive">Aktif dalam perhitungan</label>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-cyan flex-fill" type="submit"><i class="bi bi-save"></i> Simpan</button>
                        <?php if ($editCriteria): ?>
                            <a href="data_kriteria.php" class="btn btn-outline-light">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Bobot preferensi</p>
                        <h2 class="section-title">Kriteria SAW & TOPSIS</h2>
                    </div>
                    <span class="badge text-bg-info">Total bobot dinormalisasi otomatis</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Kriteria</th>
                                <th>Field</th>
                                <th>Atribut</th>
                                <th>Bobot</th>
                                <th>Bobot Normal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($preparedRows as $item): ?>
                            <tr>
                                <td><span class="code-pill"><?= e($item['code']); ?></span></td>
                                <td><?= e($item['name']); ?></td>
                                <td><?= e($fields[$item['field_key']] ?? $item['field_key']); ?></td>
                                <td><span class="badge <?= $item['attribute'] === 'cost' ? 'text-bg-warning' : 'text-bg-success'; ?>"><?= e($item['attribute']); ?></span></td>
                                <td><?= e($item['weight']); ?></td>
                                <td><?= number_format((float) $item['normalized_weight'] * 100, 2); ?>%</td>
                                <td><?= (int) $item['is_active'] === 1 ? '<span class="text-info">Aktif</span>' : '<span class="text-secondary">Nonaktif</span>'; ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-info" href="?edit=<?= (int) $item['id']; ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="post" class="d-inline" data-confirm="Hapus kriteria ini?">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($preparedRows)): ?>
                            <tr><td colspan="8" class="text-center text-secondary py-5">Belum ada kriteria.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
