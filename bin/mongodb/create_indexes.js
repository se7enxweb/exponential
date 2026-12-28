// create_indexes.js: the indexes the kernel's queries rely on, for a database that was imported, and the additional
// ones for a database the installer made (the installer creates every index of share/db_schema.dba itself).
//
// Run with:
//   mongosh "mongodb://<user>:<password>@localhost:27017/exp" --file create_indexes.js
//
// It can run again at any time: an index on the same fields is left as it is, whatever its name. Two indexes are
// corrected: the unique one on ezcontentobject.remote_id allowed one object without a remote id only, and an earlier version of this script made ezurlalias_ml.id unique, and the address of an object in a second
// language, which shares the id of the first, could not be stored. An index that cannot be created (two documents
// with the same value in a unique one) is reported, the others are still made, and the script ends with an error.
//
// The names are those of share/db_schema.dba. PRIMARY also tells the database driver which column gets new ids.

var expCreated = 0, expKept = 0, expFailed = 0;

function expIndex(collection, fields, options) {
  options = options || {};
  var unique = !!options.unique;
  var key = {};
  fields.forEach(function (field) { key[field] = 1; });
  var wanted = fields.join(",");
  var existing = [];
  try {
    existing = db.getCollection(collection).getIndexes();
  } catch (e) {
    // a collection that does not exist yet has no indexes; createIndex() makes it
    if (e.code !== 26) throw e;
  }
  // several documents without a value, as NULL in SQL: the index holds only the documents that have one
  var filter = null;
  (options.nullableTexts || []).forEach(function (field) { filter = filter || {}; filter[field] = { $gte: "" }; });
  var replaced = null;
  for (var i = 0; i < existing.length; i++) {
    var ascending = Object.keys(existing[i].key).every(function (field) { return Number(existing[i].key[field]) === 1; });
    if (!ascending || Object.keys(existing[i].key).join(",") !== wanted) continue;
    var plain = filter && existing[i].unique && !existing[i].partialFilterExpression;
    if (!plain && (!existing[i].unique || unique || !options.neverUnique)) {
      expKept++;
      return;
    }
    db.getCollection(collection).dropIndex(existing[i].name);
    if (plain) replaced = existing[i].name;
    print("Dropped the unique index " + existing[i].name + " of " + collection + " (" + wanted + ")");
  }
  var settings = {};
  if (options.name) settings.name = options.name;
  if (unique) settings.unique = true;
  try {
    if (filter) {
      try {
        db.getCollection(collection).createIndex(key, Object.assign({ partialFilterExpression: filter }, settings));
      } catch (e) {
        // a database without partial indexes keeps the plain one
        db.getCollection(collection).createIndex(key, settings);
        if (replaced) print("The database refused the new index (" + e.message + "); the earlier one is back");
      }
    } else {
      db.getCollection(collection).createIndex(key, settings);
    }
    expCreated++;
  } catch (e) {
    expFailed++;
    print("FAILED: index on " + collection + " (" + wanted + "): " + e.message);
  }
}

// Content object lookups
expIndex("ezcontentobject", ["id"], { name: "PRIMARY", unique: true });
expIndex("ezcontentobject", ["contentclass_id"], { name: "ezcontentobject_classid" });
expIndex("ezcontentobject", ["section_id"]);
expIndex("ezcontentobject", ["status"], { name: "ezcontentobject_status" });
expIndex("ezcontentobject", ["remote_id"], { name: "ezcontentobject_remote_id", unique: true, nullableTexts: ["remote_id"] });
expIndex("ezcontentobject", ["owner_id"], { name: "ezcontentobject_owner" });

// Tree / node navigation
expIndex("ezcontentobject_tree", ["node_id"], { name: "PRIMARY", unique: true });
expIndex("ezcontentobject_tree", ["contentobject_id"], { name: "ezcontentobject_tree_co_id" });
expIndex("ezcontentobject_tree", ["parent_node_id"], { name: "ezcontentobject_tree_p_node_id" });
expIndex("ezcontentobject_tree", ["main_node_id"]);
expIndex("ezcontentobject_tree", ["path_string"], { name: "ezcontentobject_tree_path" });
expIndex("ezcontentobject_tree", ["depth", "sort_field", "sort_order"]);

// Object attributes
expIndex("ezcontentobject_attribute", ["contentobject_id", "version"]);
expIndex("ezcontentobject_attribute", ["contentclassattribute_id"], { name: "ezcontentobject_classattr_id" });
expIndex("ezcontentobject_attribute", ["language_code"], { name: "ezcontentobject_attribute_language_code" });

// Versions
expIndex("ezcontentobject_version", ["contentobject_id", "version"], { name: "idx_object_version_objver" });
expIndex("ezcontentobject_version", ["status"], { name: "ezcobj_version_status" });
expIndex("ezcontentobject_version", ["creator_id"], { name: "ezcobj_version_creator_id" });

// Names
expIndex("ezcontentobject_name", ["contentobject_id", "content_version", "content_translation"], { name: "PRIMARY", unique: true });

// Content classes
expIndex("ezcontentclass", ["identifier"]);
expIndex("ezcontentclass", ["version"], { name: "ezcontentclass_version" });
expIndex("ezcontentclass_attribute", ["contentclass_id", "version"]);
expIndex("ezcontentclass_attribute", ["identifier"]);

// URL aliases, critical for navigation. The id is not unique: the addresses of an object in several languages share it
expIndex("ezurlalias_ml", ["parent", "text_md5"], { name: "PRIMARY", unique: true });
expIndex("ezurlalias_ml", ["action", "is_original", "is_alias"]);
expIndex("ezurlalias_ml", ["id"], { name: "ezurlalias_ml_id", neverUnique: true });
expIndex("ezurlalias_ml", ["link"]);

// User / auth
expIndex("ezuser", ["login"], { name: "ezuser_login", unique: true });
expIndex("ezuser", ["email"]);
expIndex("ezuser", ["contentobject_id"], { name: "PRIMARY", unique: true });

// Roles and policies
expIndex("ezrole", ["name"]);
expIndex("ezpolicy", ["role_id"], { name: "ezpolicy_role_id" });
expIndex("ezpolicy_limitation", ["policy_id"], { name: "policy_id" });
expIndex("ezuser_role", ["contentobject_id"], { name: "ezuser_role_contentobject_id" });

// States
expIndex("ezcobj_state_group", ["identifier"], { name: "ezcobj_state_group_identifier", unique: true });
expIndex("ezcobj_state", ["group_id", "identifier"], { name: "ezcobj_state_identifier", unique: true });
expIndex("ezcobj_state_link", ["contentobject_id"]);

// Sections
expIndex("ezsection", ["identifier"]);

// Info collector
expIndex("ezinfocollection", ["contentobject_id"]);

// Search
expIndex("ezsearch_object_word_link", ["word_id"], { name: "ezsearch_object_word_link_word" });
expIndex("ezsearch_object_word_link", ["contentobject_id"], { name: "ezsearch_object_word_link_object" });
expIndex("ezsearch_word", ["word"], { name: "ezsearch_word_word_i" });

// Languages
expIndex("ezcontent_language", ["id"], { name: "PRIMARY", unique: true });
expIndex("ezcontent_language", ["locale"]);

print("Indexes: " + expCreated + " created, " + expKept + " already there, " + expFailed + " failed.");
if (expFailed) quit(1);
