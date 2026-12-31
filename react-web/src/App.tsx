import { useState, type FormEvent } from 'react'
import {
  ApiRequestError,
  apiBaseUrl,
  cancelOrder,
  createProduct,
  getSalesReport,
  placeOrder,
  type Order,
  type Product,
  type SalesReport,
} from './api/client'
import './App.css'

type Page = 'overview' | 'products' | 'orders' | 'reports'
type ApiStatus = 'unknown' | 'online' | 'offline'
type Feedback = { kind: 'success' | 'error'; message: string }

const navigation: { id: Page; label: string; abbreviation: string }[] = [
  { id: 'overview', label: 'Resumen', abbreviation: 'RS' },
  { id: 'products', label: 'Productos', abbreviation: 'PR' },
  { id: 'orders', label: 'Pedidos', abbreviation: 'PD' },
  { id: 'reports', label: 'Ventas', abbreviation: 'VT' },
]

const pageTitles: Record<Page, { title: string; subtitle: string }> = {
  overview: {
    title: 'Resumen',
    subtitle: 'Un espacio para operar el catálogo, los pedidos y las ventas.',
  },
  products: {
    title: 'Productos',
    subtitle: 'Registra productos y su inventario inicial.',
  },
  orders: {
    title: 'Pedidos',
    subtitle: 'Crea pedidos y gestiona cancelaciones.',
  },
  reports: {
    title: 'Reporte de ventas',
    subtitle: 'Consulta las ventas confirmadas en un rango de fechas.',
  },
}

function formatMoney(amountInCents: number, currency: string): string {
  return new Intl.NumberFormat('es-BO', {
    style: 'currency',
    currency,
  }).format(amountInCents / 100)
}

function formatDate(date: Date): string {
  return new Intl.DateTimeFormat('es-BO', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(date)
}

function toMessage(error: unknown): string {
  return error instanceof Error ? error.message : 'Ocurrió un error inesperado.'
}

function FeedbackMessage({ feedback }: { feedback: Feedback | null }) {
  if (feedback === null) {
    return null
  }

  return (
    <div className={`feedback feedback--${feedback.kind}`} role={feedback.kind === 'error' ? 'alert' : 'status'}>
      <span className="feedback__mark" aria-hidden="true">
        {feedback.kind === 'success' ? 'OK' : '!'}
      </span>
      <p>{feedback.message}</p>
    </div>
  )
}

function App() {
  const [page, setPage] = useState<Page>('overview')
  const [todayLabel] = useState(() => formatDate(new Date()))
  const [apiStatus, setApiStatus] = useState<ApiStatus>('unknown')
  const [products, setProducts] = useState<Product[]>([])
  const [orders, setOrders] = useState<Order[]>([])
  const [report, setReport] = useState<SalesReport | null>(null)

  function markRequestSuccess() {
    setApiStatus('online')
  }

  function markRequestFailure(error: unknown) {
    setApiStatus(
      error instanceof ApiRequestError && error.status !== undefined ? 'online' : 'offline',
    )
  }

  function addProduct(product: Product) {
    setProducts((current) => [product, ...current.filter((item) => item.id !== product.id)])
  }

  function addOrder(order: Order) {
    setOrders((current) => [order, ...current.filter((item) => item.id !== order.id)])
  }

  function updateOrder(order: Order) {
    setOrders((current) => (
      current.some((item) => item.id === order.id)
        ? current.map((item) => (item.id === order.id ? order : item))
        : [order, ...current]
    ))
  }

  const currentPage = pageTitles[page]

  return (
    <div className="app-shell">
      <aside className="sidebar">
        <a className="brand" href="#inicio" onClick={() => setPage('overview')}>
          <span className="brand__mark" aria-hidden="true">D</span>
          <span className="brand__text">
            <strong>DPAP Store</strong>
            <small>Panel de operaciones</small>
          </span>
        </a>

        <div className="sidebar__section-label">MENU PRINCIPAL</div>
        <nav className="main-nav" aria-label="Navegación principal">
          {navigation.map((item) => (
            <button
              key={item.id}
              className={`nav-item${page === item.id ? ' nav-item--active' : ''}`}
              type="button"
              aria-current={page === item.id ? 'page' : undefined}
              onClick={() => setPage(item.id)}
            >
              <span className="nav-item__icon" aria-hidden="true">{item.abbreviation}</span>
              <span>{item.label}</span>
              {item.id === 'orders' && orders.length > 0 && (
                <span className="nav-item__count">{orders.length}</span>
              )}
            </button>
          ))}
        </nav>

        <div className="sidebar__bottom">
          <div className="api-card">
            <div className="api-card__heading">
              <span className={`status-dot status-dot--${apiStatus}`} />
              <strong>
                {apiStatus === 'online' && 'API disponible'}
                {apiStatus === 'offline' && 'API sin conexión'}
                {apiStatus === 'unknown' && 'API sin verificar'}
              </strong>
            </div>
            <span className="api-card__label">URL configurada</span>
            <code title={apiBaseUrl}>{apiBaseUrl}</code>
            <span className="api-card__hint">El estado se actualiza al realizar una operación.</span>
          </div>
          <div className="sidebar__version">Frontend · React + TypeScript</div>
        </div>
      </aside>

      <main className="main-content">
        <header className="topbar">
          <div className="breadcrumbs">
            <span>Operaciones</span>
            <span className="breadcrumbs__separator">/</span>
            <strong>{currentPage.title}</strong>
          </div>
          <div className="topbar__right">
            <span className="environment-tag"><span /> ENTORNO LOCAL</span>
            <div className="avatar" aria-label="Usuario">JV</div>
          </div>
        </header>

        <div className="page-container">
          <section className="page-heading">
            <div>
              <p className="eyebrow">{todayLabel}</p>
              <h1>{currentPage.title}</h1>
              <p className="page-heading__subtitle">{currentPage.subtitle}</p>
            </div>
            {page === 'overview' && (
              <button className="button button--primary" type="button" onClick={() => setPage('orders')}>
                <span aria-hidden="true">+</span> Crear pedido
              </button>
            )}
          </section>

          {page === 'overview' && (
            <Overview
              products={products}
              orders={orders}
              report={report}
              onNavigate={setPage}
            />
          )}
          {page === 'products' && (
            <ProductForm
              onCreated={addProduct}
              onRequestSuccess={markRequestSuccess}
              onRequestFailure={markRequestFailure}
            />
          )}
          {page === 'orders' && (
            <OrdersPage
              products={products}
              orders={orders}
              onCreated={addOrder}
              onUpdated={updateOrder}
              onRequestSuccess={markRequestSuccess}
              onRequestFailure={markRequestFailure}
            />
          )}
          {page === 'reports' && (
            <ReportPage
              report={report}
              onLoaded={setReport}
              onRequestSuccess={markRequestSuccess}
              onRequestFailure={markRequestFailure}
            />
          )}

          <footer className="page-footer">
            <span>DPAP Store <span className="page-footer__dot">·</span> Gestión de pedidos</span>
            <span>Los datos recientes se mantienen solo durante esta sesión.</span>
          </footer>
        </div>
      </main>
    </div>
  )
}

function Overview({
  products,
  orders,
  report,
  onNavigate,
}: {
  products: Product[]
  orders: Order[]
  report: SalesReport | null
  onNavigate: (page: Page) => void
}) {
  const confirmedOrders = orders.filter((order) => order.status === 'CONFIRMED')
  const localRevenue = confirmedOrders.reduce((total, order) => total + order.totalInCents, 0)
  const localCurrency = confirmedOrders[0]?.currency ?? 'BOB'

  return (
    <>
      <section className="stats-grid" aria-label="Actividad de esta sesión">
        <StatCard
          label="Productos registrados"
          value={String(products.length)}
          detail="En esta sesión"
          icon="PR"
          tone="blue"
        />
        <StatCard
          label="Pedidos operados"
          value={String(orders.length)}
          detail={`${confirmedOrders.length} confirmados en esta sesión`}
          icon="PD"
          tone="green"
        />
        <StatCard
          label="Importe de pedidos"
          value={formatMoney(localRevenue, localCurrency)}
          detail="Total local confirmado"
          icon="BO"
          tone="purple"
        />
        <StatCard
          label="Último reporte"
          value={report ? formatMoney(report.totalInCents, report.currency) : '--'}
          detail={report ? `${report.from} al ${report.to}` : 'Sin consultar'}
          icon="VT"
          tone="orange"
        />
      </section>

      <section className="content-grid">
        <div className="panel panel--welcome">
          <div className="welcome-banner">
            <div className="welcome-banner__content">
              <span className="welcome-banner__eyebrow">CENTRO DE OPERACIONES</span>
              <h2>Todo listo para gestionar tu tienda.</h2>
              <p>Registra productos, procesa compras y consulta las ventas confirmadas desde un solo lugar.</p>
              <button className="button button--light" type="button" onClick={() => onNavigate('products')}>
                Registrar producto <span aria-hidden="true">→</span>
              </button>
            </div>
            <div className="welcome-banner__art" aria-hidden="true">
              <div className="art-card art-card--back" />
              <div className="art-card art-card--front">
                <span className="art-card__symbol">DP</span>
                <span className="art-card__line" />
                <span className="art-card__line art-card__line--short" />
                <span className="art-card__check">✓</span>
              </div>
              <span className="art-spark art-spark--one">+</span>
              <span className="art-spark art-spark--two">·</span>
            </div>
          </div>
          <div className="quick-actions">
            <button type="button" className="quick-action" onClick={() => onNavigate('products')}>
              <span className="quick-action__icon quick-action__icon--blue">01</span>
              <span><strong>Agregar producto</strong><small>Catálogo e inventario</small></span>
              <span className="quick-action__arrow">→</span>
            </button>
            <button type="button" className="quick-action" onClick={() => onNavigate('orders')}>
              <span className="quick-action__icon quick-action__icon--green">02</span>
              <span><strong>Procesar pedido</strong><small>Reserva de inventario</small></span>
              <span className="quick-action__arrow">→</span>
            </button>
            <button type="button" className="quick-action" onClick={() => onNavigate('reports')}>
              <span className="quick-action__icon quick-action__icon--orange">03</span>
              <span><strong>Ver ventas</strong><small>Reporte por fechas</small></span>
              <span className="quick-action__arrow">→</span>
            </button>
          </div>
        </div>

        <aside className="panel activity-panel">
          <div className="panel-heading">
            <div>
              <h2>Actividad reciente</h2>
              <p>Pedidos gestionados en esta sesión</p>
            </div>
            <span className="panel-heading__badge">{orders.length}</span>
          </div>
          {orders.length === 0 ? (
            <div className="empty-state empty-state--compact">
              <span className="empty-state__icon" aria-hidden="true">PD</span>
              <strong>Aún no hay pedidos</strong>
              <span>Los pedidos que crees aparecerán aquí.</span>
            </div>
          ) : (
            <div className="recent-orders">
              {orders.slice(0, 4).map((order) => (
                <div className="recent-order" key={order.id}>
                  <span className="recent-order__icon">#</span>
                  <span className="recent-order__details">
                    <strong>Pedido #{order.id}</strong>
                    <small>{order.customerId}</small>
                  </span>
                  <span className={`order-status order-status--${order.status.toLowerCase()}`}>
                    {order.status === 'CONFIRMED' ? 'Confirmado' : 'Cancelado'}
                  </span>
                  <strong className="recent-order__amount">
                    {formatMoney(order.totalInCents, order.currency)}
                  </strong>
                </div>
              ))}
            </div>
          )}
          {orders.length > 0 && (
            <button className="text-link" type="button" onClick={() => onNavigate('orders')}>
              Gestionar pedidos <span aria-hidden="true">→</span>
            </button>
          )}
          <div className="activity-note">
            <span aria-hidden="true">i</span>
            La API no ofrece una consulta de historial. Esta lista es temporal y local.
          </div>
        </aside>
      </section>
    </>
  )
}

function StatCard({
  label,
  value,
  detail,
  icon,
  tone,
}: {
  label: string
  value: string
  detail: string
  icon: string
  tone: string
}) {
  return (
    <article className="stat-card">
      <div className={`stat-card__icon stat-card__icon--${tone}`} aria-hidden="true">{icon}</div>
      <div className="stat-card__body">
        <span className="stat-card__label">{label}</span>
        <strong className="stat-card__value">{value}</strong>
        <span className="stat-card__detail">{detail}</span>
      </div>
      <span className="stat-card__decoration" aria-hidden="true">↗</span>
    </article>
  )
}

function ProductForm({
  onCreated,
  onRequestSuccess,
  onRequestFailure,
}: {
  onCreated: (product: Product) => void
  onRequestSuccess: () => void
  onRequestFailure: (error: unknown) => void
}) {
  const [sku, setSku] = useState('')
  const [name, setName] = useState('')
  const [price, setPrice] = useState('')
  const [currency, setCurrency] = useState('BOB')
  const [onHand, setOnHand] = useState('0')
  const [submitting, setSubmitting] = useState(false)
  const [feedback, setFeedback] = useState<Feedback | null>(null)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSubmitting(true)
    setFeedback(null)

    try {
      const product = await createProduct({
        sku: sku.trim(),
        name: name.trim(),
        priceInCents: Math.round(Number(price) * 100),
        currency,
        onHand: Number(onHand),
      })
      onCreated(product)
      onRequestSuccess()
      setFeedback({
        kind: 'success',
        message: `Producto "${product.name}" registrado con ID ${product.id}.`,
      })
      setSku('')
      setName('')
      setPrice('')
      setOnHand('0')
    } catch (error) {
      onRequestFailure(error)
      setFeedback({ kind: 'error', message: toMessage(error) })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <section className="workflow-layout">
      <div className="panel form-panel">
        <div className="panel-heading panel-heading--form">
          <div className="panel-heading__icon panel-heading__icon--blue">PR</div>
          <div>
            <h2>Nuevo producto</h2>
            <p>Completa los datos del catálogo y el stock inicial.</p>
          </div>
        </div>
        <FeedbackMessage feedback={feedback} />
        <form className="form-grid" onSubmit={submit}>
          <label className="field">
            <span>SKU <em>*</em></span>
            <input
              autoComplete="off"
              maxLength={100}
              onChange={(event) => setSku(event.currentTarget.value)}
              placeholder="Ej. SKU-001"
              required
              value={sku}
            />
          </label>
          <label className="field">
            <span>Nombre del producto <em>*</em></span>
            <input
              maxLength={255}
              onChange={(event) => setName(event.currentTarget.value)}
              placeholder="Ej. Teclado mecánico"
              required
              value={name}
            />
          </label>
          <div className="form-grid__row">
            <label className="field">
              <span>Precio unitario <em>*</em></span>
              <div className="input-with-prefix">
                <span>{currency}</span>
                <input
                  inputMode="decimal"
                  min="0"
                  onChange={(event) => setPrice(event.currentTarget.value)}
                  placeholder="0.00"
                  required
                  step="0.01"
                  type="number"
                  value={price}
                />
              </div>
              <small>Se enviará a la API como centavos enteros.</small>
            </label>
            <label className="field">
              <span>Moneda</span>
              <select onChange={(event) => setCurrency(event.currentTarget.value)} value={currency}>
                <option value="BOB">BOB — Boliviano</option>
                <option value="USD">USD — Dólar</option>
                <option value="EUR">EUR — Euro</option>
              </select>
            </label>
          </div>
          <label className="field field--short">
            <span>Inventario inicial <em>*</em></span>
            <input
              min="0"
              onChange={(event) => setOnHand(event.currentTarget.value)}
              required
              step="1"
              type="number"
              value={onHand}
            />
            <small>Unidades disponibles al registrar el producto.</small>
          </label>
          <div className="form-actions">
            <span className="form-required"><em>*</em> Campos obligatorios</span>
            <button className="button button--primary" disabled={submitting} type="submit">
              {submitting ? 'Registrando…' : 'Registrar producto'}
              {!submitting && <span aria-hidden="true">→</span>}
            </button>
          </div>
        </form>
      </div>

      <aside className="workflow-aside">
        <div className="panel info-panel">
          <span className="info-panel__eyebrow">INFORMACION</span>
          <h3>Registro de catálogo</h3>
          <p>La operación crea el producto y su inventario inicial de forma transaccional.</p>
          <div className="info-row"><span>Endpoint</span><code>POST /api/products</code></div>
          <div className="info-row"><span>Respuesta</span><span>201 Created</span></div>
        </div>
        <div className="tip-card">
          <span className="tip-card__icon" aria-hidden="true">i</span>
          <p>Guarda el ID devuelto. Lo necesitarás para crear un pedido; la API aún no expone un listado de productos.</p>
        </div>
      </aside>
    </section>
  )
}

function OrdersPage({
  products,
  orders,
  onCreated,
  onUpdated,
  onRequestSuccess,
  onRequestFailure,
}: {
  products: Product[]
  orders: Order[]
  onCreated: (order: Order) => void
  onUpdated: (order: Order) => void
  onRequestSuccess: () => void
  onRequestFailure: (error: unknown) => void
}) {
  return (
    <section className="orders-layout">
      <OrderForm
        products={products}
        onCreated={onCreated}
        onRequestSuccess={onRequestSuccess}
        onRequestFailure={onRequestFailure}
      />
      <CancelOrderForm
        orders={orders}
        onUpdated={onUpdated}
        onRequestSuccess={onRequestSuccess}
        onRequestFailure={onRequestFailure}
      />
    </section>
  )
}

function OrderForm({
  products,
  onCreated,
  onRequestSuccess,
  onRequestFailure,
}: {
  products: Product[]
  onCreated: (order: Order) => void
  onRequestSuccess: () => void
  onRequestFailure: (error: unknown) => void
}) {
  const [customerId, setCustomerId] = useState('')
  const [customerEmail, setCustomerEmail] = useState('')
  const [lines, setLines] = useState([{ id: 1, productId: '', quantity: '1' }])
  const [nextLineId, setNextLineId] = useState(2)
  const [submitting, setSubmitting] = useState(false)
  const [feedback, setFeedback] = useState<Feedback | null>(null)

  function addLine(productId = '') {
    setLines((current) => [...current, { id: nextLineId, productId, quantity: '1' }])
    setNextLineId((current) => current + 1)
  }

  function updateLine(lineId: number, key: 'productId' | 'quantity', value: string) {
    setLines((current) => current.map((line) => (
      line.id === lineId ? { ...line, [key]: value } : line
    )))
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const productIds = lines.map((line) => Number(line.productId))
    if (new Set(productIds).size !== productIds.length) {
      setFeedback({
        kind: 'error',
        message: 'Cada producto puede aparecer una sola vez en el pedido. Ajusta la cantidad de la línea existente.',
      })
      return
    }

    setSubmitting(true)
    setFeedback(null)

    try {
      const order = await placeOrder({
        customerId: customerId.trim(),
        customerEmail: customerEmail.trim(),
        lines: lines.map((line) => ({
          productId: Number(line.productId),
          quantity: Number(line.quantity),
        })),
      })
      onCreated(order)
      onRequestSuccess()
      setFeedback({
        kind: 'success',
        message: `Pedido #${order.id} confirmado por ${formatMoney(order.totalInCents, order.currency)}.`,
      })
      setCustomerId('')
      setCustomerEmail('')
      setLines([{ id: nextLineId, productId: '', quantity: '1' }])
      setNextLineId((current) => current + 1)
    } catch (error) {
      onRequestFailure(error)
      setFeedback({ kind: 'error', message: toMessage(error) })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="panel form-panel">
      <div className="panel-heading panel-heading--form">
        <div className="panel-heading__icon panel-heading__icon--green">PD</div>
        <div>
          <h2>Crear pedido</h2>
          <p>La API reserva inventario y confirma el pedido al crearlo.</p>
        </div>
      </div>
      <FeedbackMessage feedback={feedback} />
      <form className="form-grid" onSubmit={submit}>
        <label className="field">
          <span>ID del cliente <em>*</em></span>
          <input
            onChange={(event) => setCustomerId(event.currentTarget.value)}
            placeholder="Ej. CUST-001"
            required
            value={customerId}
          />
        </label>
        <label className="field">
          <span>Correo electrónico <em>*</em></span>
          <input
            autoComplete="email"
            onChange={(event) => setCustomerEmail(event.currentTarget.value)}
            placeholder="cliente@ejemplo.com"
            required
            type="email"
            value={customerEmail}
          />
        </label>
        <div className="line-items">
          <div className="line-items__heading">
            <span>Productos del pedido <em>*</em></span>
            <button className="button button--text" onClick={() => addLine()} type="button">
              + Agregar línea
            </button>
          </div>
          {products.length > 0 && (
            <div className="known-products">
              <span>Registrados en esta sesión:</span>
              {products.slice(0, 4).map((product) => (
                <button key={product.id} onClick={() => addLine(String(product.id))} type="button">
                  #{product.id} {product.name}
                </button>
              ))}
            </div>
          )}
          {lines.map((line, index) => (
            <div className="order-line" key={line.id}>
              <label className="field">
                <span>Producto {index + 1} — ID</span>
                <input
                  min="1"
                  onChange={(event) => updateLine(line.id, 'productId', event.currentTarget.value)}
                  placeholder="ID del producto"
                  required
                  step="1"
                  type="number"
                  value={line.productId}
                />
              </label>
              <label className="field">
                <span>Cantidad</span>
                <input
                  min="1"
                  onChange={(event) => updateLine(line.id, 'quantity', event.currentTarget.value)}
                  required
                  step="1"
                  type="number"
                  value={line.quantity}
                />
              </label>
              <button
                aria-label={`Quitar producto ${index + 1}`}
                className="remove-line"
                disabled={lines.length === 1}
                onClick={() => setLines((current) => current.filter((item) => item.id !== line.id))}
                type="button"
              >
                ×
              </button>
            </div>
          ))}
          {products.length === 0 && (
            <p className="field-hint">No hay catálogo consultable desde la API. Ingresa el ID de un producto existente.</p>
          )}
        </div>
        <div className="form-actions">
          <span className="form-required"><em>*</em> Campos obligatorios</span>
          <button className="button button--primary" disabled={submitting} type="submit">
            {submitting ? 'Procesando…' : 'Crear y confirmar pedido'}
            {!submitting && <span aria-hidden="true">→</span>}
          </button>
        </div>
      </form>
    </div>
  )
}

function CancelOrderForm({
  orders,
  onUpdated,
  onRequestSuccess,
  onRequestFailure,
}: {
  orders: Order[]
  onUpdated: (order: Order) => void
  onRequestSuccess: () => void
  onRequestFailure: (error: unknown) => void
}) {
  const [orderId, setOrderId] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [feedback, setFeedback] = useState<Feedback | null>(null)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSubmitting(true)
    setFeedback(null)

    try {
      const order = await cancelOrder(Number(orderId))
      onUpdated(order)
      onRequestSuccess()
      setFeedback({ kind: 'success', message: `El pedido #${order.id} fue cancelado.` })
      setOrderId('')
    } catch (error) {
      onRequestFailure(error)
      setFeedback({ kind: 'error', message: toMessage(error) })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <aside className="panel cancel-panel">
      <div className="panel-heading panel-heading--form">
        <div className="panel-heading__icon panel-heading__icon--orange">AN</div>
        <div>
          <h2>Cancelar pedido</h2>
          <p>La cancelación libera las unidades reservadas.</p>
        </div>
      </div>
      <FeedbackMessage feedback={feedback} />
      <form className="form-grid" onSubmit={submit}>
        <label className="field">
          <span>ID del pedido <em>*</em></span>
          <input
            min="1"
            onChange={(event) => setOrderId(event.currentTarget.value)}
            placeholder="Ej. 42"
            required
            step="1"
            type="number"
            value={orderId}
          />
        </label>
        <button className="button button--danger" disabled={submitting} type="submit">
          {submitting ? 'Cancelando…' : 'Cancelar pedido'}
        </button>
      </form>
      {orders.length > 0 && (
        <div className="cancel-recent">
          <span>Pedidos conocidos en esta sesión</span>
          {orders.slice(0, 5).map((order) => (
            <button
              disabled={order.status === 'CANCELLED'}
              key={order.id}
              onClick={() => setOrderId(String(order.id))}
              type="button"
            >
              <span>#{order.id} · {order.customerId}</span>
              <small>{order.status === 'CANCELLED' ? 'Cancelado' : 'Seleccionar'}</small>
            </button>
          ))}
        </div>
      )}
      <div className="api-endpoint-note">POST /api/orders/{'{id}'}/cancel</div>
    </aside>
  )
}

function initialDateRange(): { from: string; to: string } {
  const today = new Date()
  const to = new Date(today.getTime() - today.getTimezoneOffset() * 60_000).toISOString().slice(0, 10)
  const firstDay = new Date(today.getFullYear(), today.getMonth(), 1)
  const from = new Date(firstDay.getTime() - firstDay.getTimezoneOffset() * 60_000)
    .toISOString()
    .slice(0, 10)

  return { from, to }
}

function ReportPage({
  report,
  onLoaded,
  onRequestSuccess,
  onRequestFailure,
}: {
  report: SalesReport | null
  onLoaded: (report: SalesReport) => void
  onRequestSuccess: () => void
  onRequestFailure: (error: unknown) => void
}) {
  const [range, setRange] = useState(initialDateRange)
  const [submitting, setSubmitting] = useState(false)
  const [feedback, setFeedback] = useState<Feedback | null>(null)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSubmitting(true)
    setFeedback(null)

    try {
      const data = await getSalesReport(range.from, range.to)
      onLoaded(data)
      onRequestSuccess()
      setFeedback({ kind: 'success', message: 'Reporte actualizado correctamente.' })
    } catch (error) {
      onRequestFailure(error)
      setFeedback({ kind: 'error', message: toMessage(error) })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <section className="report-layout">
      <div className="panel report-filter">
        <div className="panel-heading panel-heading--form">
          <div className="panel-heading__icon panel-heading__icon--purple">VT</div>
          <div>
            <h2>Periodo del reporte</h2>
            <p>Solo incluye pedidos confirmados.</p>
          </div>
        </div>
        <FeedbackMessage feedback={feedback} />
        <form className="report-filter__form" onSubmit={submit}>
          <label className="field">
            <span>Desde <em>*</em></span>
            <input
              max={range.to}
              onChange={(event) => setRange((current) => ({ ...current, from: event.currentTarget.value }))}
              required
              type="date"
              value={range.from}
            />
          </label>
          <label className="field">
            <span>Hasta <em>*</em></span>
            <input
              min={range.from}
              onChange={(event) => setRange((current) => ({ ...current, to: event.currentTarget.value }))}
              required
              type="date"
              value={range.to}
            />
          </label>
          <button className="button button--primary" disabled={submitting} type="submit">
            {submitting ? 'Consultando…' : 'Generar reporte'}
            {!submitting && <span aria-hidden="true">→</span>}
          </button>
        </form>
        <div className="api-endpoint-note">GET /api/reports/sales?from=YYYY-MM-DD&amp;to=YYYY-MM-DD</div>
      </div>

      {report ? (
        <div className="report-results">
          <div className="report-summary">
            <div>
              <span className="report-summary__label">Ingresos confirmados</span>
              <strong>{formatMoney(report.totalInCents, report.currency)}</strong>
              <small>{report.from} — {report.to}</small>
            </div>
            <span className="report-summary__icon" aria-hidden="true">VT</span>
          </div>
          <div className="panel table-panel">
            <div className="panel-heading">
              <div>
                <h2>Detalle por producto</h2>
                <p>{report.lines.length} productos con ventas</p>
              </div>
              <span className="panel-heading__badge">{report.lines.length}</span>
            </div>
            {report.lines.length === 0 ? (
              <div className="empty-state">
                <span className="empty-state__icon" aria-hidden="true">VT</span>
                <strong>Sin ventas en este periodo</strong>
                <span>Prueba con otro rango de fechas.</span>
              </div>
            ) : (
              <div className="table-scroll">
                <table>
                  <thead>
                    <tr>
                      <th>Producto</th>
                      <th>Unidades</th>
                      <th className="table-number">Ingresos</th>
                    </tr>
                  </thead>
                  <tbody>
                    {report.lines.map((line) => (
                      <tr key={line.productId}>
                        <td><span className="product-id">#{line.productId}</span> Producto {line.productId}</td>
                        <td>{line.quantity}</td>
                        <td className="table-number">{formatMoney(line.revenueInCents, report.currency)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>
      ) : (
        <div className="panel report-placeholder">
          <div className="report-placeholder__graphic" aria-hidden="true">
            <span />
            <span />
            <span />
            <span />
            <span />
          </div>
          <h2>Tu reporte aparecerá aquí</h2>
          <p>Selecciona un periodo y genera el reporte de ventas confirmadas.</p>
        </div>
      )}
    </section>
  )
}

export default App
