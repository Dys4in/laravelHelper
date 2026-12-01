{{--
  Tarjeta de documento (compartida por «Mis documentos» y «Documentos»).
  Variables: $doc (obligatoria) · $supervise (opcional): muestra autor y área.
--}}
@php
  $supervise = $supervise ?? false;
  $done = $doc->isCompleted();
  $next = $done ? 'draft' : 'completed';
  $canChangeStatus = auth()->user()->can('changeStatus', $doc);
  $canDelete = auth()->user()->can('delete', $doc);
  $canEdit = auth()->user()->can('edit', $doc);
  $openLabel = $canEdit ? 'Abrir en el editor' : 'Ver documento';
  $isSheet = \App\Support\OnlyOfficeService::isSheet(\App\Support\OnlyOfficeService::extensionOf($doc->file_path));
  $search = implode(' ', array_filter([$doc->code, $doc->title, $doc->user?->name, $doc->area?->name, $doc->template_name ?: $doc->template?->name]));
@endphp

<article class="hp-card" data-doc data-id="{{ $doc->id }}" data-code="{{ $search }}" data-status="{{ $doc->status }}">
  <div class="hp-card-body">
    <div class="hp-card-row">
      <span class="hp-badge hp-badge--{{ $doc->status }}" data-badge>{{ $doc->statusLabel() }}</span>
      <span class="hp-card-icon {{ $isSheet ? 'hp-card-icon--sheet' : '' }}" aria-hidden="true"><i class="bi {{ $isSheet ? 'bi-file-earmark-excel' : 'bi-file-earmark-word' }}"></i></span>
    </div>

    <div class="hp-card-details">
      <div class="flex items-start gap-1.5">
        <p class="hp-card-title min-w-0 flex-1 whitespace-normal break-words" title="{{ $doc->title }}">{{ $doc->title }}</p>
        @can('rename', $doc)
          <button type="button" class="shrink-0 rounded-lg p-1 text-gray-400 transition hover:bg-brand-soft hover:text-brand"
                  data-modal-open="rename-document"
                  data-fill-document_id="{{ $doc->id }}"
                  data-fill-title="{{ $doc->title }}"
                  title="Cambiar nombre" aria-label="Cambiar nombre del documento">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
        @endcan
      </div>
      <p class="truncate text-[11px] font-semibold uppercase tracking-wide text-gray-400">{{ $doc->code }}</p>

      <ul class="hp-card-meta">
        <li>
          <i class="bi bi-person" aria-hidden="true"></i>
          <span class="truncate">{{ $doc->user?->name ?? 'Usuario eliminado' }}</span>
        </li>
        @if ($supervise)
          <li><i class="bi bi-building" aria-hidden="true"></i><span class="truncate">{{ $doc->area?->name ?? 'Sin área' }}</span></li>
        @endif
        @if ($doc->template_name || $doc->template)
          <li><i class="bi bi-grid" aria-hidden="true"></i><span class="truncate">{{ $doc->template_name ?: $doc->template->name }}</span></li>
        @endif
        <li>
          <i class="bi bi-calendar-plus" aria-hidden="true"></i>
          <span>Creado <time datetime="{{ $doc->created_at->toIso8601String() }}" title="{{ $doc->created_at->format('d/m/Y H:i') }}">{{ $doc->created_at->format('d/m/Y') }}</time></span>
        </li>
        <li>
          <i class="bi bi-clock-history" aria-hidden="true"></i>
          <span>Editado {{ $doc->updated_at->locale('es')->diffForHumans() }}@if ($supervise && $doc->editor) · {{ $doc->editor->name }}@endif</span>
        </li>
      </ul>
    </div>

    <a class="hp-btn-outline" href="{{ route('documents.edit', $doc) }}">
      <i class="bi {{ $canEdit ? 'bi-pencil-square' : 'bi-eye' }} mr-2" aria-hidden="true"></i>{{ $openLabel }}
    </a>

    <div class="hp-card-foot">
      <div class="hp-card-downloads">
        {{-- PDF solo cuando esté completado; Word/Excel en cualquier estado. --}}
        @can('download', $doc)
          <a href="{{ route('documents.download', $doc) }}" class="hp-btn-outline">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar PDF
          </a>
        @else
          <button type="button" class="hp-btn-outline" disabled title="Disponible cuando el documento esté completado">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar PDF
          </button>
        @endcan
        @can('downloadOriginal', $doc)
          <a href="{{ route('documents.download.original', $doc) }}" class="hp-btn-outline">
            <i class="bi {{ $isSheet ? 'bi-file-earmark-excel' : 'bi-file-earmark-word' }}" aria-hidden="true"></i> Descargar {{ $isSheet ? 'Excel' : 'Word' }}
          </a>
        @endcan
      </div>

      @if ($canChangeStatus || $canDelete)
        <div class="hp-card-actions{{ ($canChangeStatus && $canDelete) ? ' hp-card-actions--split' : '' }}">
          @can('changeStatus', $doc)
            <form method="POST" action="{{ route('documents.status', $doc) }}"
                  data-confirm="{{ $done ? 'El documento volverá a En proceso: no se podrá descargar el PDF y su autor podrá editarlo de nuevo.' : 'Se podrá descargar el PDF y el autor ya no podrá editarlo. Puedes reabrirlo cuando quieras.' }}"
                  data-confirm-title="{{ $done ? 'Volver a En proceso' : 'Marcar como completado' }}"
                  data-confirm-text="{{ $done ? 'Volver a En proceso' : 'Completar' }}"
                  data-confirm-variant="{{ $done ? 'warning' : 'primary' }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="status" value="{{ $next }}">
              <button type="submit" class="{{ $done ? 'hp-btn-outline' : 'hp-btn-sm hp-btn-sm--ok' }}">
                <i class="bi {{ $done ? 'bi-arrow-counterclockwise' : 'bi-check2-circle' }}" aria-hidden="true"></i> {{ $done ? 'Volver a En proceso' : 'Marcar completado' }}
              </button>
            </form>
          @endcan

          {{-- Eliminar: documentos propios en cualquier estado (o cualquier documento si es admin). --}}
          @can('delete', $doc)
            <form method="POST" action="{{ route('documents.destroy', $doc) }}"
                  data-confirm="Se eliminará «{{ $doc->title }}» ({{ $doc->code }}) y su archivo. Esta acción no se puede deshacer."
                  data-confirm-title="Eliminar documento" data-confirm-text="Eliminar" data-confirm-variant="danger"
                  data-confirm-phrase="eliminar">
              @csrf
              @method('DELETE')
              <button type="submit" class="hp-btn-sm hp-btn-sm--danger">
                <i class="bi bi-trash3" aria-hidden="true"></i> Eliminar
              </button>
            </form>
          @endcan
        </div>
      @endif
    </div>
  </div>
</article>
