.PHONY: serve reset resource shield cache

serve:
	@echo "  [..] Jalanin dev server..."
	php artisan serve

reset:
	@echo "  [..] Reset DB + seed..."
	php artisan migrate:fresh --seed
	@echo "  [OK]  DB fresh"

resource:
	@read -p "  Nama resource (singular, PascalCase): " name; \
	php artisan make:filament-resource $$name --view; \
	echo "  [OK]  Resource $$name jadi"

shield:
	@echo "  [..] Generate Shield permissions..."
	php artisan shield:install
	php artisan shield:generate --all
	@echo "  [OK]  Shield siap"

cache:
	@echo "  [..] Bersihin cache..."
	php artisan config:clear
	php artisan cache:clear
	php artisan view:clear
	rm -f bootstrap/cache/*.php
	@echo "  [OK]  Cache clear"
