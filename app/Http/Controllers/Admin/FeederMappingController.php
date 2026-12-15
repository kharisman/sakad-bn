<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeederMapping;
use App\Services\FeederMappingService;
use Illuminate\Http\Request;

class FeederMappingController extends Controller
{
    public function __construct(private readonly FeederMappingService $service)
    {
    }

    public function index(Request $request)
    {
        $entity = $this->resolveEntity($request->get('entity', FeederMapping::ENTITY_PRODI));
        $entities = FeederMapping::ENTITY_LABELS;
        $rows = $this->service->rows($entity);
        $mappings = $this->service->mappingsFor($entity, $rows);

        return view('admin.feeder.index', compact('entity', 'entities', 'rows', 'mappings'));
    }

    public function update(Request $request)
    {
        $entity = $this->resolveEntity($request->input('entity'));

        $validated = $request->validate([
            'mappings' => 'nullable|array',
            'mappings.*.feeder_id' => 'nullable|string|max:255',
            'mappings.*.feeder_code' => 'nullable|string|max:255',
            'mappings.*.notes' => 'nullable|string|max:1000',
        ]);

        $localIds = $this->service->rows($entity)->pluck('id')->map(fn($id) => (int) $id);

        foreach ($validated['mappings'] ?? [] as $localId => $data) {
            if (!$localIds->contains((int) $localId)) {
                continue;
            }

            FeederMapping::updateOrCreate(
                [
                    'entity_type' => $entity,
                    'local_id' => (int) $localId,
                ],
                [
                    'feeder_id' => $data['feeder_id'] ?? null,
                    'feeder_code' => $data['feeder_code'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]
            );
        }

        return redirect()
            ->route('admin.feeder.index', ['entity' => $entity])
            ->with('success', 'Mapping Feeder berhasil disimpan.');
    }

    public function export(Request $request)
    {
        $entity = $this->resolveEntity($request->get('entity', FeederMapping::ENTITY_PRODI));
        $payload = $this->service->payload($entity);

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, "feeder-{$entity}-" . date('Y-m-d-H-i') . '.json', [
            'Content-Type' => 'application/json',
        ]);
    }

    private function resolveEntity(?string $entity): string
    {
        abort_unless(array_key_exists($entity, FeederMapping::ENTITY_LABELS), 404);

        return $entity;
    }
}
