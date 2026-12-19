<x-app title="Dashboard">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach(['Total products'=>'package','Total stock value'=>'indian-rupee','Low-stock products'=>'triangle-alert',"Today's sales"=>'receipt'] as $label => $icon)
            <section class="panel">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-medium">{{ $label }}</h2>
                    <span class="rounded-lg bg-indigo-50 p-2 text-brand"><i data-lucide="{{ $icon }}"></i></span>
                </div>
                <p class="mt-4 text-slate-500">No data yet</p>
            </section>
        @endforeach
    </div>
    <div class="grid gap-5 xl:grid-cols-3">
        @foreach([
            ['Sales overview','chart-line','Sales trends will appear after sales are recorded.'],
            ['Low-stock alerts','triangle-alert','Alerts will appear when products reach their reorder point.'],
            ['Recent transactions','arrow-left-right','Purchases and sales will appear here.']
        ] as [$label,$icon,$message])
            <section @class(['panel','xl:col-span-2'=>$loop->first,'xl:col-span-3'=>$loop->last])>
                <h2 class="text-base font-semibold">{{ $label }}</h2>
                <div class="flex min-h-44 flex-col items-center justify-center gap-3 text-center text-slate-500">
                    <span class="rounded-full bg-slate-50 p-4"><i data-lucide="{{ $icon }}"></i></span>
                    <p class="max-w-xs">{{ $message }}</p>
                </div>
            </section>
        @endforeach
    </div>
</x-app>
