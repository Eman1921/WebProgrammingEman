<?php

use OpenApi\Attributes as OA;

class AuthPaths
{
    #[OA\Post(path: '/auth/login', tags: ['auth'], security: [], summary: 'Log in',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Login')),
        responses: [new OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/Session')),
            new OA\Response(response: 400, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, description: 'Invalid credentials', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ])]
    public function postLogin() {}

    #[OA\Post(path: '/auth/register', tags: ['auth'], security: [], summary: 'Create a customer account',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Register')),
        responses: [new OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/Session')),
            new OA\Response(response: 400, description: 'Invalid input or duplicate email', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ])]
    public function postRegister() {}

    #[OA\Get(path: '/auth/me', tags: ['auth'], summary: 'Get your profile',
        responses: [new OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 401, description: 'Invalid or missing token', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ])]
    public function getMe() {}

    #[OA\Post(path: '/checkout', tags: ['orders'], summary: 'Place an order using current stock and prices',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Bag')),
        responses: [new OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/Order')),
            new OA\Response(response: 400, description: 'Invalid bag or insufficient stock', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, description: 'Invalid or missing token', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 500, description: 'Server error', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ])]
    public function postCheckout() {}

}
