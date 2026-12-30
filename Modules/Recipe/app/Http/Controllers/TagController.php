<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\Recipe\Http\Resources\TagResource;
use Modules\Recipe\Models\Tag;

#[Group('Recipe filters', weight: 20)]
class TagController extends Controller
{
    /**
     * Every recipe tag, oldest first. Its `slug` is the value of the recipe list's `tags` filter. Not paginated:
     * there are only a few.
     */
    public function index(): ApiResponse
    {
        return ApiResponse::make(TagResource::collection(Tag::query()->ordered()->get()));
    }
}
