import { del, get, post, unwrapApiData } from "./client";

export function fetchPurchaseOrders(params, config = {}) {
  return get("/purchase-orders", params, config).then((response) =>
    unwrapApiData(response)
  );
}

export function fetchPurchaseOrderNextNo(date, config = {}) {
  return get("/purchase-orders/next-no", { date }, config).then((response) =>
    unwrapApiData(response)
  );
}

export function fetchPurchaseOrderDetail(id, config = {}) {
  return get(`/purchase-orders/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createPurchaseOrder(data, config = {}) {
  return post("/purchase-orders", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deletePurchaseOrder(id, config = {}) {
  return del(`/purchase-orders/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}
