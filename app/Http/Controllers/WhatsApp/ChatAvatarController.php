<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsApp\ChatAvatarRequest;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Services\WhatsApp\ChatAvatarService;
use Symfony\Component\HttpFoundation\Response;

class ChatAvatarController extends Controller
{
    public function __construct(
        private readonly DeviceRepository $devices,
        private readonly ChatAvatarService $avatars,
    ) {}

    public function __invoke(ChatAvatarRequest $request, string $device): Response
    {
        $model = $this->devices->findForUser($request->user(), $device);

        abort_if($model === null, 404);

        $avatar = $this->avatars->forChat($model, $request->string('jid')->toString());

        abort_if($avatar === null, 404);

        return response($avatar['content'])
            ->header('Content-Type', $avatar['content_type'])
            ->header('Cache-Control', 'private, max-age=21600');
    }
}
