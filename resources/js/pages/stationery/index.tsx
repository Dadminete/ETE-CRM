import { Head, useForm } from '@inertiajs/react';
import { Package, ShoppingCart } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Product = { id: string; codigo: string; nombre: string; costo: string; precio: string; itbis_porcentaje: string; stock: string; activo: boolean };
type Account = { id: string; nombre: string; tipo: string };
type Sale = { id: string; numero_venta: string; fecha_venta: string; cuenta_financiera: string; total: string; costo_total: string; estado: string };
type Props = { products: Product[]; financialAccounts: Account[]; sales: Sale[]; canManage: boolean };
type SaleItem = { producto_id: string; cantidad: string };
const money = (value: number | string) => new Intl.NumberFormat('es-DO', { style: 'currency', currency: 'DOP' }).format(Number(value));

export default function StationeryIndex({ products, financialAccounts, sales, canManage }: Props) {
    const productForm = useForm({ codigo: '', nombre: '', descripcion: '', costo: '', precio: '', itbis_porcentaje: '18', stock: '0' });
    const [items, setItems] = useState<SaleItem[]>([{ producto_id: '', cantidad: '1' }]);
    const saleForm = useForm({ fecha_venta: new Date().toISOString().slice(0, 10), cuenta_financiera_id: '', descuento: '0', observaciones: '', items });

    function updateItem(index: number, field: keyof SaleItem, value: string) {
        const next = items.map((item, itemIndex) => itemIndex === index ? { ...item, [field]: value } : item);
        setItems(next);
        saleForm.setData('items', next);
    }

    function submitProduct(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        productForm.post('/stationery/products', { preserveScroll: true, onSuccess: () => productForm.reset() });
    }

    function submitSale(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        saleForm.post('/stationery/sales', { preserveScroll: true, onSuccess: () => { setItems([{ producto_id: '', cantidad: '1' }]); saleForm.reset('descuento', 'observaciones'); } });
    }

    return (
        <>
            <Head title="Papelería" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3"><ShoppingCart className="size-7 text-primary" /><div><h1 className="text-2xl font-semibold tracking-tight">Papelería e inventario</h1><p className="text-sm text-muted-foreground">Las ventas descuentan stock y generan ingresos, impuestos, costo de venta y movimiento de caja/banco.</p></div></header>
                {canManage && <div className="grid gap-6 xl:grid-cols-2">
                    <Card><CardHeader><CardTitle>Nuevo producto</CardTitle></CardHeader><CardContent><form className="grid gap-3" onSubmit={submitProduct}>
                        <div className="grid gap-3 sm:grid-cols-2"><div><Label>Código</Label><Input value={productForm.data.codigo} onChange={(event) => productForm.setData('codigo', event.target.value)} /><InputError message={productForm.errors.codigo} /></div><div><Label>Nombre</Label><Input value={productForm.data.nombre} onChange={(event) => productForm.setData('nombre', event.target.value)} /></div></div>
                        <div className="grid gap-3 sm:grid-cols-3"><div><Label>Costo</Label><Input type="number" min="0" step="0.01" value={productForm.data.costo} onChange={(event) => productForm.setData('costo', event.target.value)} /></div><div><Label>Precio</Label><Input type="number" min="0.01" step="0.01" value={productForm.data.precio} onChange={(event) => productForm.setData('precio', event.target.value)} /></div><div><Label>Stock</Label><Input type="number" min="0" step="0.001" value={productForm.data.stock} onChange={(event) => productForm.setData('stock', event.target.value)} /></div></div>
                        <div><Label>ITBIS %</Label><Input type="number" min="0" max="100" step="0.01" value={productForm.data.itbis_porcentaje} onChange={(event) => productForm.setData('itbis_porcentaje', event.target.value)} /></div>
                        <Button type="submit" disabled={productForm.processing}><Package className="size-4" />Crear producto</Button>
                    </form></CardContent></Card>
                    <Card><CardHeader><CardTitle>Registrar venta</CardTitle><CardDescription>El inventario se bloquea durante la operación.</CardDescription></CardHeader><CardContent><form className="grid gap-3" onSubmit={submitSale}>
                        <div className="grid gap-3 sm:grid-cols-2"><div><Label>Fecha</Label><Input type="date" value={saleForm.data.fecha_venta} onChange={(event) => saleForm.setData('fecha_venta', event.target.value)} /></div><div><Label>Cuenta financiera</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={saleForm.data.cuenta_financiera_id} onChange={(event) => saleForm.setData('cuenta_financiera_id', event.target.value)}><option value="">Seleccione...</option>{financialAccounts.map((account) => <option key={account.id} value={account.id}>{account.nombre}</option>)}</select><InputError message={saleForm.errors.cuenta_financiera_id} /></div></div>
                        {items.map((item, index) => <div key={index} className="grid gap-3 sm:grid-cols-2"><div><Label>Producto</Label><select className="h-9 w-full rounded-md border bg-background px-3" value={item.producto_id} onChange={(event) => updateItem(index, 'producto_id', event.target.value)}><option value="">Seleccione...</option>{products.filter((product) => product.activo).map((product) => <option key={product.id} value={product.id}>{product.nombre} · stock {product.stock}</option>)}</select></div><div><Label>Cantidad</Label><Input type="number" min="0.001" step="0.001" value={item.cantidad} onChange={(event) => updateItem(index, 'cantidad', event.target.value)} /></div></div>)}
                        <Button type="button" variant="outline" onClick={() => { const next = [...items, { producto_id: '', cantidad: '1' }]; setItems(next); saleForm.setData('items', next); }}>Agregar producto</Button>
                        <div><Label>Descuento</Label><Input type="number" min="0" step="0.01" value={saleForm.data.descuento} onChange={(event) => saleForm.setData('descuento', event.target.value)} /></div>
                        <InputError message={saleForm.errors.items} />
                        <Button type="submit" disabled={saleForm.processing}>Registrar venta</Button>
                    </form></CardContent></Card>
                </div>}
                <Card><CardHeader><CardTitle>Inventario</CardTitle></CardHeader><CardContent className="overflow-x-auto"><table className="w-full text-sm"><thead><tr className="border-b text-left"><th className="p-2">Código</th><th>Producto</th><th className="text-right">Costo</th><th className="text-right">Precio</th><th className="text-right">Stock</th></tr></thead><tbody>{products.map((product) => <tr key={product.id} className="border-b"><td className="p-2 font-mono text-xs">{product.codigo}</td><td>{product.nombre}</td><td className="text-right">{money(product.costo)}</td><td className="text-right">{money(product.precio)}</td><td className="text-right">{product.stock}</td></tr>)}</tbody></table></CardContent></Card>
                <Card><CardHeader><CardTitle>Ventas recientes</CardTitle></CardHeader><CardContent className="overflow-x-auto"><table className="w-full text-sm"><thead><tr className="border-b text-left"><th className="p-2">Número</th><th>Fecha</th><th>Cuenta</th><th>Estado</th><th className="text-right">Costo</th><th className="text-right">Total</th></tr></thead><tbody>{sales.map((sale) => <tr key={sale.id} className="border-b"><td className="p-2 font-mono text-xs">{sale.numero_venta}</td><td>{sale.fecha_venta}</td><td>{sale.cuenta_financiera}</td><td>{sale.estado}</td><td className="text-right">{money(sale.costo_total)}</td><td className="text-right">{money(sale.total)}</td></tr>)}</tbody></table></CardContent></Card>
            </div>
        </>
    );
}
