<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Validator;
use App\Models\Lot;

/**
 * Admin lot registry management: see every lot and who has claimed it,
 * and add new lots to the community.
 */
class LotController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $this->render('admin/lots/index', [
            'title'  => 'Lot registry',
            'lots'   => Lot::all(),
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $errors = Validator::check($_POST, [
            'phase'      => ['required', 'int'],
            'lot_number' => ['required', 'int'],
        ]);

        $phase = (int) ($_POST['phase'] ?? 0);
        $lotNumber = (int) ($_POST['lot_number'] ?? 0);

        if (!isset($errors['phase']) && $phase < 1) {
            $errors['phase'] = 'Phase must be 1 or higher.';
        }
        if (!isset($errors['lot_number']) && $lotNumber < 1) {
            $errors['lot_number'] = 'Lot number must be 1 or higher.';
        }
        if ($errors === [] && Lot::exists($phase, $lotNumber)) {
            $errors['lot_number'] = 'That lot already exists in the registry.';
        }

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('admin/lots/index', [
                'title'  => 'Lot registry',
                'lots'   => Lot::all(),
                'errors' => $errors,
            ]);

            return;
        }

        Lot::create($phase, $lotNumber);

        flash('success', 'Lot ' . lot_label($phase, $lotNumber) . ' added to the registry.');
        redirect('/admin/lots');
    }
}
