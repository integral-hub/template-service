<?php

namespace App\Http\Controllers;

use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TemplateController extends Controller
{
    // List templates with pagination
    public function index(Request $request)
    {
        $perPage = (int) $request->query('limit', 20);
        $page = (int) $request->query('page', 1);

        $q = Template::query();

        if ($code = $request->query('code')) $q->where('code', $code);
        if ($lang = $request->query('language')) $q->where('language', $lang);

        $p = $q->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $p->items(),
            'meta' => [
                'total' => $p->total(),
                'limit' => $p->perPage(),
                'page' => $p->currentPage(),
                'total_pages' => $p->lastPage(),
                'has_next' => $p->hasMorePages(),
                'has_previous' => $p->currentPage() > 1,
            ]
        ]);
    }

    // Show a single template
    public function show(Request $request, string $code)
    {
        $lang = $request->query('lang', 'en');
        $version = $request->query('version', 'latest');

        $cacheKey = "template:{$code}:{$lang}:{$version}";

        $template = Cache::remember($cacheKey, 300, function() use ($code, $lang, $version) {
            $q = Template::where('code', $code)
                ->where('language', $lang)
                ->where('active', true);

            if ($version === 'latest') {
                return $q->orderByDesc('version')->first();
            }

            return $q->where('version', (int)$version)->first();
        });

        if (!$template) {
            return response()->json(['success' => false, 'message' => 'Template not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'code' => $template->code,
                'language' => $template->language,
                'title' => $template->title,
                'body' => $template->body,
                'version' => $template->version,
                'metadata' => $template->metadata,
            ]
        ]);
    }

    // Store a new template
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|unique:templates,code',
            'language' => 'nullable|string',
            'title' => 'nullable|string',
            'body' => 'required|string',
            'version' => 'nullable|integer',
            'active' => 'nullable|boolean',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $data['language'] = $data['language'] ?? 'en';

        if (empty($data['version'])) {
            $latest = Template::where('code', $data['code'])->max('version');
            $data['version'] = ($latest ? $latest + 1 : 1);
        }

        $template = Template::create($data);

        Cache::forget("template:{$template->code}:{$template->language}:latest");

        return response()->json(['success' => true, 'data' => $template], 201);
    }

    // Update a template
    public function update(Request $request, Template $template)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'sometimes|string|unique:templates,code,' . $template->id,
            'language' => 'nullable|string',
            'title' => 'nullable|string',
            'body' => 'nullable|string',
            'version' => 'nullable|integer',
            'active' => 'nullable|boolean',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $template->update($validator->validated());

        Cache::forget("template:{$template->code}:{$template->language}:latest");

        return response()->json(['success' => true, 'data' => $template]);
    }
    public function view(Template $template)
    {
        return response()->json([
            'success' => true,
            'data' => $template
        ]);
    }


    // Delete a template
    public function destroy(Template $template)
    {
        $template->delete();
        Cache::forget("template:{$template->code}:{$template->language}:latest");

        return response()->json(['success' => true, 'message' => 'Template deleted']);
    }
}
