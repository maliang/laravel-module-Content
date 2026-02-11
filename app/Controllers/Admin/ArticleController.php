<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Tag, Ellipsis, Image};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm, RichEditor};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Article;
use Modules\Content\Models\Category;
use Modules\Content\Models\Tag as TagModel;

class ArticleController extends CrudController
{
    protected function getModelClass(): string
    {
        return Article::class;
    }

    protected function getResourceName(): string
    {
        return '文章';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['category', 'tags'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('is_top')) {
            $query->where('is_top', $request->input('is_top'));
        }

        if ($request->filled('is_recommend')) {
            $query->where('is_recommend', $request->input('is_recommend'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'slug' => 'required|string|max:200|unique:cms_articles,slug',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'cover' => 'nullable|string|max:255',
            'category_id' => 'required|integer|exists:cms_categories,id',
            'status' => 'required|string|in:draft,pending,published',
            'is_top' => 'boolean',
            'is_recommend' => 'boolean',
            'allow_comment' => 'boolean',
            'tags' => 'array',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'title' => 'required|string|max:200',
            'slug' => "required|string|max:200|unique:cms_articles,slug,{$id}",
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'cover' => 'nullable|string|max:255',
            'category_id' => 'required|integer|exists:cms_categories,id',
            'status' => 'required|string|in:draft,pending,published',
            'is_top' => 'boolean',
            'is_recommend' => 'boolean',
            'allow_comment' => 'boolean',
            'tags' => 'array',
        ];
    }

    protected function afterStore($model, array $validated): void
    {
        if (isset($validated['tags'])) {
            $model->tags()->sync($validated['tags']);
        }
        if ($validated['status'] === 'published' && !$model->published_at) {
            $model->update(['published_at' => now()]);
        }
    }

    protected function afterUpdate($model, array $validated): void
    {
        if (isset($validated['tags'])) {
            $model->tags()->sync($validated['tags']);
        }
        if ($validated['status'] === 'published' && !$model->published_at) {
            $model->update(['published_at' => now()]);
        }
    }

    protected function listUi(): array
    {
        $statusOptions = [
            ['label' => '草稿', 'value' => 'draft'],
            ['label' => '待审核', 'value' => 'pending'],
            ['label' => '已发布', 'value' => 'published'],
        ];

        $categoryOptions = Category::active()->get()->map(fn($c) => ['label' => $c->name, 'value' => $c->id])->toArray();
        $tagOptions = TagModel::ordered()->get()->map(fn($t) => ['label' => $t->name, 'value' => $t->id])->toArray();

        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['标题', 'title', Input::make()->props(['placeholder' => '请输入文章标题'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => '请输入URL标识'])],
                ['分类', 'category_id', Select::make()->props([
                    'placeholder' => '请选择分类',
                    'options' => $categoryOptions,
                ])],
                ['标签', 'tags', Select::make()->props([
                    'placeholder' => '请选择标签',
                    'multiple' => true,
                    'options' => $tagOptions,
                ]), []],
                ['封面', 'cover', Input::make()->props(['placeholder' => '请输入封面图片URL'])],
                ['摘要', 'excerpt', Input::make()->props(['type' => 'textarea', 'rows' => 3, 'placeholder' => '请输入文章摘要'])],
                ['内容', 'content', RichEditor::make()],
                ['状态', 'status', Select::make()->props([
                    'options' => $statusOptions,
                ]), 'draft'],
                ['置顶', 'is_top', SwitchC::make(), false],
                ['推荐', 'is_recommend', SwitchC::make(), false],
                ['允许评论', 'allow_comment', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('文章管理')
            ->apiPrefix('/api/admin/cms/articles')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'cover', 'title' => '封面', 'width' => 100, 'slot' => [
                    Image::make()->props([
                        'src' => '{{ slotData.row.cover }}',
                        'width' => 60,
                        'height' => 40,
                        'objectFit' => 'cover',
                        'fallbackSrc' => 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 40"><rect fill="%23f0f0f0" width="60" height="40"/></svg>',
                    ])->if('slotData.row.cover'),
                ]],
                ['key' => 'title', 'title' => '标题', 'width' => 250, 'slot' => [
                    Ellipsis::make()->props(['lineClamp' => 2, 'tooltip' => true])->children('{{ slotData.row.title }}'),
                ]],
                ['key' => 'category.name', 'title' => '分类', 'width' => 120, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children('{{ slotData.row.category?.name || "-" }}'),
                ]],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()
                        ->props([
                            'type' => '{{ slotData.row.status === "published" ? "success" : (slotData.row.status === "pending" ? "warning" : "default") }}',
                        ])
                        ->children('{{ slotData.row.status === "published" ? "已发布" : (slotData.row.status === "pending" ? "待审核" : "草稿") }}'),
                ]],
                ['key' => 'is_top', 'title' => '置顶', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_top }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/articles/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'top', 'is_top' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'is_recommend', 'title' => '推荐', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_recommend }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/articles/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'recommend', 'is_recommend' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'view_count', 'title' => '浏览', 'width' => 80],
                ['key' => 'comment_count', 'title' => '评论', 'width' => 80],
                ['key' => 'published_at', 'title' => '发布时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ { ...slotData.row, tags: slotData.row.tags?.map(t => t.id) || [] } }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/cms/articles/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1500)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '标题/标识', 'clearable' => true])],
                ['分类', 'category_id', Select::make()->props([
                    'placeholder' => '全部分类',
                    'clearable' => true,
                    'options' => $categoryOptions,
                ])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增文章'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/articles/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/articles')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑文章" : "新增文章" }}', $form, ['style' => 'width: 900px']);

        return success($schema->build());
    }
}
