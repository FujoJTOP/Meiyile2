import { del, get, post, unwrapApiData } from "./client";

export function fetchSaleOrders(params, config = {}) {
  return get("/sale-orders", params, config).then((response) =>
    unwrapApiData(response)
  );
}

export function fetchSaleOrderNextNo(date, config = {}) {
  return get("/sale-orders/next-no", { date }, config).then((response) =>
    unwrapApiData(response)
  );
}

export function fetchSaleOrderDetail(id, config = {}) {
  return get(`/sale-orders/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createSaleOrder(data, config = {}) {
  return post("/sale-orders", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deleteSaleOrder(id, config = {}) {
  return del(`/sale-orders/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}
