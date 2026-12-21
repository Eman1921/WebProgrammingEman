<?php

require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/OrderService.php';
require_once __DIR__ . '/KitService.php';
require_once __DIR__ . '/../dao/OrderItemDao.php';

class OrderItemService extends BaseService
{
    private OrderService $order_service;
    private KitService $kit_service;

    public function __construct()
    {
        parent::__construct(new OrderItemDao(), 'Order item');
        $this->order_service = new OrderService();
        $this->kit_service = new KitService();
    }

    public function get_for_user(array $user): array
    {
        return $user['role'] === 'admin' ? $this->get_all() : $this->dao->get_by_user($user['id']);
    }

    public function get_one_for_user(int $id, array $user): array
    {
        $record = $this->get_by_id($id);
        $this->check_owner($this->order_service->get_by_id($record['order_id']), $user);
        return $record;
    }

    public function add(array $data): array
    {
        $data = $this->validate($data);
        $this->dao->begin_transaction();
        try {
            $line = $this->dao->add($data);
            $this->order_service->refresh_total($line['order_id']);
            $this->dao->commit();
            return $line;
        } catch (Throwable $error) {
            $this->dao->rollback();
            throw $error;
        }
    }

    public function update(array $data, int $id): array
    {
        $previous = $this->get_by_id($id);
        $data = $this->validate($data);
        $this->dao->begin_transaction();
        try {
            $line = $this->update_record($data, $id);
            $this->order_service->refresh_total($previous['order_id']);
            if ($line['order_id'] !== $previous['order_id']) {
                $this->order_service->refresh_total($line['order_id']);
            }
            $this->dao->commit();
            return $line;
        } catch (Throwable $error) {
            $this->dao->rollback();
            throw $error;
        }
    }

    public function delete(int $id): bool
    {
        $line = $this->get_by_id($id);
        $this->dao->begin_transaction();
        try {
            $deleted = parent::delete($id);
            $this->order_service->refresh_total($line['order_id']);
            $this->dao->commit();
            return $deleted;
        } catch (Throwable $error) {
            $this->dao->rollback();
            throw $error;
        }
    }

    private function validate(array $data): array
    {
        Validator::required($data, ['order_id', 'kit_id', 'quantity', 'unit_price']);
        $data['order_id'] = Validator::integer($data, 'order_id', 1, PHP_INT_MAX);
        $data['kit_id'] = Validator::integer($data, 'kit_id', 1, PHP_INT_MAX);
        $data['quantity'] = Validator::integer($data, 'quantity', 1, PHP_INT_MAX);
        $data['unit_price'] = Validator::number($data, 'unit_price', 0);
        $this->order_service->get_by_id($data['order_id']);
        $this->kit_service->get_by_id($data['kit_id']);
        unset($data['id']);
        return $data;
    }
}
