import { del, get, post, put, unwrapApiData } from "./client";

export function fetchProductCategories(config = {}) {
  return get("/product-categories", null, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createProductCategory(data, config = {}) {
  return post("/product-categories", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function updateProductCategory(id, data, config = {}) {
  return put(`/product-categories/${id}`, data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deleteProductCategory(id, config = {}) {
  return del(`/product-categories/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}
