import { del, get, post, put, unwrapApiData } from "./client";

export function fetchProducts(params, config = {}) {
  return get("/products", params, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createProduct(data, config = {}) {
  return post("/products", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function updateProduct(id, data, config = {}) {
  return put(`/products/${id}`, data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deleteProduct(id, config = {}) {
  return del(`/products/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}
