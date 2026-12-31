## 2026-12-30: The example of the template operator tool runs, and the survey finds operators without code

### Fixed

- Fixed: The example for trying an operator without a page, in the `doc/examples.php` that the template operator tool
  (`setup/templateoperator`) writes, now works. Before, it printed nothing and then stopped with an error.
- Fixed: The comment on `namedParameterPerOperator()` in the generated class says what the function decides, and shows
  the parameters by position. The template parser does not accept a name inside the brackets of an operator.
- Fixed: In `setup/radsurvey`, under "What a template can call", an operator or function whose class cannot be found is
  shown as "class not found". Before, it was shown as "live". `setup/radsurvey/(show)/problems` lists it as broken when
  its extension is active, and says what to do.
- Fixed: Generated files write "license" in American English, and a copyright holder whose name ends with a period, such
  as "Example Ltd.", no longer gets a second one.
