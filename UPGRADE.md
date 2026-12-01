# Оновлення з 1.x до 2.0

2.0 — переписаний модуль. Налаштування, код перевізника `novaposhta` і коди способів `novaposhta_to_warehouse`
та `novaposhta_to_door` не змінилися, тож старі замовлення й налаштування працюють і далі.

1. Оновіть пакет. Назва пакета тепер `yu-dev/module-nova-poshta`:

   ```bash
   composer remove yu/novaposhta          # лише якщо 1.x ставили через composer
   composer require yu-dev/module-nova-poshta:^2.0
   ```

   Якщо 1.x було скопійовано в `app/code/Yu/NovaPoshta`, спочатку видаліть цю папку.

2. Виконайте оновлення:

   ```bash
   bin/magento setup:upgrade
   bin/magento setup:di:compile
   bin/magento cache:flush
   ```

3. Імпортуйте довідник заново. 2.0 зберігає його в нових таблицях, тому способи доставки не показуються,
   доки імпорт не завершиться:

   ```bash
   bin/magento novaposhta:data:import
   ```

   Імпорт триває близько 10 хвилин. Далі він запускається cron щоночі.

4. Перевірте **Stores → Configuration → Sales → Delivery Methods → Nova Poshta**. Ключ API тепер зберігається
   зашифрованим. Нові налаштування: спосіб «у поштомат», запасні ціни, відправник для ТТН, відстеження.
   Накладений платіж вмикається в **Payment Methods → Cash on Delivery (Nova Poshta)**.

## Що видалено

- Таблиці `novaposhta_city`, `novaposhta_warehouse` і `novaposhta_shipment` замінюють старі 1.x таблиці.
  та колонки 1.x у `quote_address`.
- Маршрути REST 1.x під `/V1/novaposhta/*` замінено новими — див. розділ «REST і GraphQL» у [README](README.md).
