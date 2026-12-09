<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\Library\Services\LibraryService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('School Library')]
class LibraryPage extends Component
{
    public string $search = '';

    public string $category = '';

    public function render(PortalContextService $portalContext, LibraryService $libraryService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $child = $portalContext->getActiveChild($user);

        $books = $libraryService->searchBooks(
            query: $this->search,
            category: $this->category !== '' ? $this->category : null,
            schoolId: $schoolId,
        );

        $loans = $child !== null
            ? $libraryService->getStudentLoans((int) $child->getKey(), $schoolId)
            : collect();

        return view('portal::livewire.library', [
            'child' => $child,
            'books' => $books,
            'loans' => $loans,
            'categories' => ['Textbook', 'Novel', 'Reference', 'Past Questions'],
        ]);
    }
}
