export interface Product {
  id: number
  sku: string
  name: string
  priceInCents: number
  currency: string
}

export interface OrderLineInput {
  productId: number
  quantity: number
}

export interface OrderLine {
  productId: number
  quantity: number
  unitPriceInCents: number
}

export interface Order {
  id: number
  customerId: string
  status: string
  totalInCents: number
  currency: string
  lines: OrderLine[]
}

export interface SalesReportLine {
  productId: number
  quantity: number
  revenueInCents: number
}

export interface SalesReport {
  from: string
  to: string
  totalInCents: number
  currency: string
  lines: SalesReportLine[]
}

export interface ApiErrorResponse {
  error: string
}

export class ApiRequestError extends Error {
  readonly status?: number

  constructor(message: string, status?: number) {
    super(message)
    this.name = 'ApiRequestError'
    this.status = status
  }
}

const configuredBaseUrl = import.meta.env.VITE_API_BASE_URL
export const apiBaseUrl = (configuredBaseUrl || 'http://localhost:8008').replace(/\/+$/, '')

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function record(value: unknown, resource: string): Record<string, unknown> {
  if (!isRecord(value)) {
    throw new ApiRequestError(`La respuesta de ${resource} no tiene el formato esperado.`)
  }

  return value
}

function stringField(value: unknown, field: string, resource: string): string {
  if (typeof value !== 'string') {
    throw new ApiRequestError(`La respuesta de ${resource} no contiene un campo "${field}" válido.`)
  }

  return value
}

function integerField(value: unknown, field: string, resource: string): number {
  if (typeof value !== 'number' || !Number.isSafeInteger(value)) {
    throw new ApiRequestError(`La respuesta de ${resource} no contiene un campo "${field}" válido.`)
  }

  return value
}

function parseProduct(payload: unknown): Product {
  const data = record(payload, 'productos')

  return {
    id: integerField(data.id, 'id', 'productos'),
    sku: stringField(data.sku, 'sku', 'productos'),
    name: stringField(data.name, 'name', 'productos'),
    priceInCents: integerField(data.priceInCents, 'priceInCents', 'productos'),
    currency: stringField(data.currency, 'currency', 'productos'),
  }
}

function parseOrderLine(payload: unknown): OrderLine {
  const data = record(payload, 'pedidos')

  return {
    productId: integerField(data.productId, 'productId', 'pedidos'),
    quantity: integerField(data.quantity, 'quantity', 'pedidos'),
    unitPriceInCents: integerField(data.unitPriceInCents, 'unitPriceInCents', 'pedidos'),
  }
}

function parseOrder(payload: unknown): Order {
  const data = record(payload, 'pedidos')
  if (!Array.isArray(data.lines)) {
    throw new ApiRequestError('La respuesta de pedidos no contiene líneas válidas.')
  }

  return {
    id: integerField(data.id, 'id', 'pedidos'),
    customerId: stringField(data.customerId, 'customerId', 'pedidos'),
    status: stringField(data.status, 'status', 'pedidos'),
    totalInCents: integerField(data.totalInCents, 'totalInCents', 'pedidos'),
    currency: stringField(data.currency, 'currency', 'pedidos'),
    lines: data.lines.map(parseOrderLine),
  }
}

function parseSalesLine(payload: unknown): SalesReportLine {
  const data = record(payload, 'reporte de ventas')

  return {
    productId: integerField(data.productId, 'productId', 'reporte de ventas'),
    quantity: integerField(data.quantity, 'quantity', 'reporte de ventas'),
    revenueInCents: integerField(data.revenueInCents, 'revenueInCents', 'reporte de ventas'),
  }
}

function parseSalesReport(payload: unknown): SalesReport {
  const data = record(payload, 'reporte de ventas')
  if (!Array.isArray(data.lines)) {
    throw new ApiRequestError('La respuesta del reporte no contiene líneas válidas.')
  }

  return {
    from: stringField(data.from, 'from', 'reporte de ventas'),
    to: stringField(data.to, 'to', 'reporte de ventas'),
    totalInCents: integerField(data.totalInCents, 'totalInCents', 'reporte de ventas'),
    currency: stringField(data.currency, 'currency', 'reporte de ventas'),
    lines: data.lines.map(parseSalesLine),
  }
}

async function request(path: string, method: 'GET' | 'POST', body?: unknown): Promise<unknown> {
  let response: Response
  try {
    response = await fetch(`${apiBaseUrl}${path}`, {
      method,
      headers: body === undefined ? undefined : { 'Content-Type': 'application/json' },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch (error) {
    if (error instanceof TypeError) {
      throw new ApiRequestError(
        `No se pudo conectar con ${apiBaseUrl}. Comprueba que la API esté activa y permita el origen de React.`,
      )
    }

    throw error
  }

  const responseText = await response.text()
  let payload: unknown
  try {
    payload = JSON.parse(responseText) as unknown
  } catch {
    if (!response.ok) {
      throw new ApiRequestError(
        `La API respondió con HTTP ${response.status}, pero no devolvió un error JSON.`,
        response.status,
      )
    }

    throw new ApiRequestError('La API devolvió una respuesta que no es JSON.')
  }

  if (!response.ok) {
    const message = isRecord(payload) && typeof payload.error === 'string'
      ? payload.error
      : `La API respondió con HTTP ${response.status}.`
    throw new ApiRequestError(message, response.status)
  }

  return payload
}

export async function createProduct(input: {
  sku: string
  name: string
  priceInCents: number
  currency: string
  onHand: number
}): Promise<Product> {
  return parseProduct(await request('/api/products', 'POST', input))
}

export async function placeOrder(input: {
  customerId: string
  customerEmail: string
  lines: OrderLineInput[]
}): Promise<Order> {
  return parseOrder(await request('/api/orders', 'POST', input))
}

export async function cancelOrder(orderId: number): Promise<Order> {
  return parseOrder(await request(`/api/orders/${orderId}/cancel`, 'POST'))
}

export async function getSalesReport(from: string, to: string): Promise<SalesReport> {
  const query = new URLSearchParams({ from, to })
  return parseSalesReport(await request(`/api/reports/sales?${query.toString()}`, 'GET'))
}
