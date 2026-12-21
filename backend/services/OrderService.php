<?php

require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/../dao/OrderDao.php';
require_once __DIR__ . '/../dao/KitDao.php';
require_once __DIR__ . '/../dao/OrderItemDao.php';

class OrderService extends BaseService
{
    private UserService $user_service;
    private OrderItemDao $order_item_dao;

    public function __construct()
    {
        parent::__construct(new OrderDao(), 'Order');
        $this->user_service = new UserService();
        $this->order_item_dao = new OrderItemDao();
    }

    public function checkout(array $data, array $user): array
    {
        $items = $data['items'] ?? null;
        if (!is_array($items) || !$items) {
            throw new ValidationException('Add a kit to your bag before checkout.');
        }
        $kits = new KitDao();
        $this->dao->begin_transaction();
        try {
            $order = $this->add(['user_id' => $user['id'], 'total_amount' => 0]);
            foreach ($items as $item) {
                if (!is_array($item)) {
                    throw new ValidationException('Invalid bag item.');
                }
                $id = Validator::integer($item, 'kit_id', 1, PHP_INT_MAX);
                $quantity = Validator::integer($item, 'quantity', 1, 999);
                if (!$kits->reserve($id, $quantity)) {
                    throw new ValidationException('A kit is no longer available in that quantity. Check your bag.');
                }
                $kit = $kits->get_by_id($id);
                $this->order_item_dao->add([
                    'order_id' => $order['id'], 'kit_id' => $id, 'quantity' => $quantity, 'unit_price' => $kit['price']
                ]);
            }
            $order = $this->refresh_total($order['id']);
            $this->dao->commit();
            return $order;
        } catch (Throwable $error) {
            $this->dao->rollback();
            throw $error;
        }
    }

    private function line_total(array $items): float
    {
        $cents = 0;
        foreach ($items as $item) {
            $cents += round($item['unit_price'] * 100) * $item['quantity'];
        }
        if ($cents > 9999999999) {
            throw new ValidationException('The order total is too large.');
        }
        return $cents / 100;
    }

    public function refresh_total(int $id): array
    {
        $items = $this->order_item_dao->get_by_order($id);
        return $this->update_record(['total_amount' => $this->line_total($items)], $id);
    }

    public function get_for_user(array $user): array
    {
        return $user['role'] === 'admin' ? $this->get_all() : $this->dao->get_by_user($user['id']);
    }

    public function get_one_for_user(int $id, array $user): array
    {
        $record = $this->get_by_id($id);
        $this->check_owner($record, $user);
        return $record;
    }

    public function add(array $data): array
    {
        $data = $this->validate($data);
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }
        return $this->dao->add($data);
    }

    public function update(array $data, int $id): array
    {
        $this->get_by_id($id);
        $data = $this->validate($data);
        $items = $this->order_item_dao->get_by_order($id);
        if ($items && $data['total_amount'] != $this->line_total($items)) {
            throw new ValidationException('Change the order items to adjust the total for this order.');
        }
        return $this->update_record($data, $id);
    }

    public function delete(int $id): bool
    {
        $this->get_by_id($id);
        if (count($this->order_item_dao->get_by_order($id)) > 0) {
            throw new ValidationException('Delete the order items before deleting the order.');
        }
        return parent::delete($id);
    }

    private function validate(array $data): array
    {
        Validator::required($data, ['user_id', 'total_amount']);
        $data['user_id'] = Validator::integer($data, 'user_id', 1, PHP_INT_MAX);
        $this->user_service->get_by_id($data['user_id']);
        $data['total_amount'] = Validator::number($data, 'total_amount', 0);
        if (array_key_exists('status', $data)) {
            $data['status'] = Validator::choice($data, 'status', ['pending', 'paid', 'shipped', 'delivered', 'cancelled']);
        }
        unset($data['id'], $data['created_at']);
        return $data;
    }
}
