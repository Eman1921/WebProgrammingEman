<?php

use OpenApi\Attributes as OA;

class CategoryPaths
{
    #[OA\Get(path: '/categories', security: [], tags: ['categories'], summary: 'List categories', responses: [new OA\Response(response: 200, description: 'Category list', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Category'))), new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getCategories() {}

    #[OA\Get(path: '/categories/{id}', security: [], tags: ['categories'], summary: 'Get one category', parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Category', content: new OA\JsonContent(ref: '#/components/schemas/Category')), new OA\Response(response: 404, description: 'Category not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getCategoriesById() {}

    #[OA\Post(path: '/categories', tags: ['categories'], summary: 'Admin only - Create a category', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CategoryInput')), responses: [
        new OA\Response(response: 401, description: 'Missing, invalid or expired token', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 403, description: 'Insufficient role or record belongs to another user', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 201, description: 'Created category', content: new OA\JsonContent(ref: '#/components/schemas/Category')), new OA\Response(response: 400, description: 'Invalid or duplicate category', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postCategories() {}

    #[OA\Put(path: '/categories/{id}', tags: ['categories'], summary: 'Admin only - Update a category', parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CategoryInput')), responses: [
        new OA\Response(response: 401, description: 'Missing, invalid or expired token', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 403, description: 'Insufficient role or record belongs to another user', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 200, description: 'Updated category', content: new OA\JsonContent(ref: '#/components/schemas/Category')), new OA\Response(response: 400, description: 'Invalid or duplicate category', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 404, description: 'Category not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putCategoriesById() {}

    #[OA\Delete(path: '/categories/{id}', tags: ['categories'], summary: 'Admin only - Delete a category', parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [
        new OA\Response(response: 401, description: 'Missing, invalid or expired token', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 403, description: 'Insufficient role or record belongs to another user', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 200, description: 'Category deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')), new OA\Response(response: 400, description: 'Category still has kits', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 404, description: 'Category not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteCategoriesById() {}
}
